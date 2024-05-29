@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
    <img src="https://apexfusion.org/logo.svg" class="logo" alt="ApexFusion Logo">
{{ $slot }}
@endif
</a>
</td>
</tr>
