@props(['label' => '', 'strong' => false, 'actions' => false, 'colspan' => null])
<td @if ($colspan) colspan="{{ $colspan }}" @endif data-label="{{ $label }}"
    {{ $attributes->class(['px-3 py-3.5 text-[14px] first:pl-5', 'font-medium' => $strong, 'text-right pr-5 admin-actions' => $actions]) }}>{{ $slot }}</td>
