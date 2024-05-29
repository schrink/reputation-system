@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
    <img src="https://developers.apexfusion.org/logo.svg" class="logo" alt="ApexFusion Logo" style="display: block;">
    <span style="display: block;">{{ $slot }}</span>
</a>
</td>
</tr>
