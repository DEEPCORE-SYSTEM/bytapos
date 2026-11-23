<ul class="nav nav-pills nav-justified">
  <li class="nav-item">
    <a class="nav-link @if($active == 'install') active @endif" href="{{ route('install.index') }}">Instructions</a>
  </li>
  <li class="nav-item">
    <a class="nav-link @if($active == 'server') active @endif" href="{{ route('install.checkServer') }}">Server Requirements</a>
  </li>
  <li class="nav-item">
    <a class="nav-link @if($active == 'app_details') active @endif" href="{{ route('install.details') }}">Application Details</a>
  </li>
  <li class="nav-item">
    <span class="nav-link disabled @if($active == 'success') active @endif">Success</span>
  </li>
</ul>
<br/>
