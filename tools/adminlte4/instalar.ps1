$ErrorActionPreference = 'Stop'
$raiz = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '../..'))
$destino = Join-Path $raiz 'public/vendor/adminlte4'
$temporal = Join-Path ([IO.Path]::GetTempPath()) ('adminlte-' + [guid]::NewGuid())
$paquetes = @(
    @{ Nombre='admin-lte'; Version='4.10.0'; Carpeta=''; Archivos=@('dist/css/adminlte.css*','dist/js/adminlte.js*') },
    @{ Nombre='bootstrap'; Version='5.3.8'; Carpeta='plugins/bootstrap'; Archivos=@('dist/css/bootstrap.min.css*','dist/js/bootstrap.bundle.min.js*') },
    @{ Nombre='bootstrap-icons'; Version='1.13.1'; Carpeta='plugins/bootstrap-icons'; Archivos=@('font') },
    @{ Nombre='@fontsource/source-sans-3'; Version='5.0.12'; Carpeta='plugins/source-sans-3'; Archivos=@('index.css','files/*-400-normal.woff*') },
    @{ Nombre='chart.js'; Version='4.5.1'; Carpeta='plugins/chartjs'; Archivos=@('dist/chart.umd*') },
    @{ Nombre='overlayscrollbars'; Version='2.11.0'; Carpeta='plugins/overlayscrollbars'; Archivos=@('styles/overlayscrollbars.min.css','browser/overlayscrollbars.browser.es6.min.js*') },
    @{ Nombre='sortablejs'; Version='1.15.0'; Carpeta='plugins/sortablejs'; Archivos=@('Sortable.min.js') },
    @{ Nombre='jsvectormap'; Version='1.5.3'; Carpeta='plugins/jsvectormap'; Archivos=@('dist/css/jsvectormap.min.css','dist/js/jsvectormap.min.js','dist/maps/world.js') }
)
New-Item -ItemType Directory -Force $temporal,$destino | Out-Null
$registro = @()
try {
    foreach ($paquete in $paquetes) {
        $meta = Invoke-RestMethod ('https://registry.npmjs.org/' + $paquete.Nombre + '/' + $paquete.Version)
        $archivo = Join-Path $temporal 'paquete.tgz'
        Invoke-WebRequest -UseBasicParsing $meta.dist.tarball -OutFile $archivo
        $hash = (Get-FileHash $archivo -Algorithm SHA1).Hash.ToLowerInvariant()
        if ($hash -ne $meta.dist.shasum) { throw ('Integridad incorrecta: ' + $paquete.Nombre) }
        $extraccion = Join-Path $temporal ($paquete.Nombre.Replace('/','-').Replace('@',''))
        New-Item -ItemType Directory -Force $extraccion | Out-Null
        tar -xzf $archivo -C $extraccion
        if ($LASTEXITCODE -ne 0) { throw 'No se pudo extraer el paquete.' }
        $origen = Join-Path $extraccion 'package'
        $base = Join-Path $destino $paquete.Carpeta
        New-Item -ItemType Directory -Force $base | Out-Null
        foreach ($patron in ($paquete.Archivos + @('LICENSE*','OFL*','COPYING*','package.json'))) {
            foreach ($item in (Get-ChildItem (Join-Path $origen $patron) -ErrorAction SilentlyContinue)) {
                $relativo = [IO.Path]::GetRelativePath($origen,$item.FullName)
                $salida = Join-Path $base $relativo
                New-Item -ItemType Directory -Force (Split-Path $salida) | Out-Null
                Copy-Item -LiteralPath $item.FullName -Destination $salida -Recurse -Force
            }
        }
        $registro += @{ paquete=$paquete.Nombre; version=$paquete.Version; origen=$meta.dist.tarball; sha1=$hash; integridad=$meta.dist.integrity; carpeta=$paquete.Carpeta }
    }
    $referencia = Get-Content (Join-Path $PSScriptRoot 'index.original.html') -Raw
    $imagenes = [regex]::Matches($referencia,'src="\./(assets/img/[^"]+)"') | ForEach-Object { $_.Groups[1].Value } | Sort-Object -Unique
    foreach ($imagen in $imagenes) {
        $salida = Join-Path $destino $imagen
        New-Item -ItemType Directory -Force (Split-Path $salida) | Out-Null
        Invoke-WebRequest -UseBasicParsing ('https://raw.githubusercontent.com/ColorlibHQ/AdminLTE/v4.10.0/dist/' + $imagen) -OutFile $salida
    }
    Invoke-WebRequest -UseBasicParsing 'https://raw.githubusercontent.com/KingSora/OverlayScrollbars/v2.11.0/LICENSE' -OutFile (Join-Path $destino 'plugins/overlayscrollbars/LICENSE')
    $registro | ConvertTo-Json -Depth 5 | Set-Content (Join-Path $destino 'versiones.json') -Encoding utf8
} finally {
    $comprobada = [IO.Path]::GetFullPath($temporal)
    $raizTemporal = [IO.Path]::GetFullPath([IO.Path]::GetTempPath())
    if ($comprobada.StartsWith($raizTemporal) -and (Split-Path $comprobada -Leaf).StartsWith('adminlte-')) {
        Remove-Item -LiteralPath $comprobada -Recurse -Force
    }
}
