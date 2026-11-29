@php($map = ['pending'=>'warning text-dark','accepted'=>'info text-dark','rejected'=>'danger','in_progress'=>'primary','completed'=>'success','cancelled'=>'secondary'])
<span class="badge text-bg-{{ $map[$status] ?? 'light' }}">{{ ucfirst(str_replace('_',' ',$status)) }}</span>
