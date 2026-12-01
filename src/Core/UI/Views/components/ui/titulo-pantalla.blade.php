{{-- Título de la pantalla en la barra de arriba (UI-037): reemplaza al título general mientras está en la vista,
     para no repetir el nombre dentro de la página (por ejemplo «Nueva reparación», «Nuevo stock»). --}}
@teleport('#titulo-pantalla')
    <span>{{ $slot }}</span>
@endteleport
