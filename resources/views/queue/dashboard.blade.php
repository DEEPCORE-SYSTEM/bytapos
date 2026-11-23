@extends('layouts.app')
@section('title', 'Queue Dashboard - CorePOS')
@section('content')
<section class="app-content-header d-print-none">
<div class="container-fluid">
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
<div>
<h1 class="mb-1 fs-3">Queue Dashboard</h1>
<p class="text-muted mb-0">Queue health and worker activity</p>
</div>
<div class="d-flex gap-2">
<button type="button" class="btn btn-outline-primary btn-sm" onclick="refreshStats()"><i class="fas fa-sync-alt me-1"></i> Refresh</button>
<button type="button" class="btn btn-success btn-sm" onclick="testQueue()"><i class="fas fa-play me-1"></i> Test Queue</button>
</div>
</div>
</div>
</section>
<section class="app-content d-print-none">
<div class="container-fluid">
<div class="row mb-4">
<div class="col-12">
<div class="alert alert-{{ $health['status'] === 'healthy' ? 'success' : ($health['status'] === 'warning' ? 'warning' : 'danger') }}"
id="health-status" role="status">
<h5><i class="fas fa-heartbeat"></i> System Health: {{ ucfirst($health['status']) }}
</h5>
@if(!empty($health['issues']))
<ul class="mb-0">
@foreach($health['issues'] as $issue)
<li>{{ $issue }}</li>
@endforeach
</ul>
@endif
</div>
</div>
</div>
<div class="row g-3">
<div class="col-md-3">
<div class="info-box h-100 mb-0">
<span class="info-box-icon bg-info">
<i class="fas fa-list"></i>
</span>
<div class="info-box-content">
<span class="info-box-text">Default Queue</span>
<span class="info-box-number" id="default-queue">{{ $stats['default'] }}</span>
</div>
</div>
</div>
<div class="col-md-3">
<div class="info-box h-100 mb-0">
<span class="info-box-icon bg-warning">
<i class="fas fa-exclamation-triangle"></i>
</span>
<div class="info-box-content">
<span class="info-box-text">High Priority</span>
<span class="info-box-number" id="high-queue">{{ $stats['high'] }}</span>
</div>
</div>
</div>
<div class="col-md-3">
<div class="info-box h-100 mb-0">
<span class="info-box-icon bg-secondary">
<i class="fas fa-clock"></i>
</span>
<div class="info-box-content">
<span class="info-box-text">Low Priority</span>
<span class="info-box-number" id="low-queue">{{ $stats['low'] }}</span>
</div>
</div>
</div>
<div class="col-md-3">
<div class="info-box h-100 mb-0">
<span class="info-box-icon bg-danger">
<i class="fas fa-times-circle"></i>
</span>
<div class="info-box-content">
<span class="info-box-text">Failed Jobs</span>
<span class="info-box-number" id="failed-jobs">{{ $stats['failed'] }}</span>
</div>
</div>
</div>
</div>
<div class="row g-3 mt-1">
<div class="col-md-4">
<div class="card h-100">
<div class="card-header py-2">
<h2 class="card-title mb-0">Cache Performance</h2>
</div>
<div class="card-body">
<div class="progress mb-2">
<div class="progress-bar bg-success" role="progressbar"
style="width: {{ $stats['cache_hit_rate'] }}%" id="cache-hit-rate">
{{ $stats['cache_hit_rate'] }}%
</div>
</div>
<small class="text-muted">Cache Hit Rate</small>
</div>
</div>
</div>
<div class="col-md-4">
<div class="card h-100">
<div class="card-header py-2">
<h2 class="card-title mb-0">Memory Usage</h2>
</div>
<div class="card-body">
<h4 id="redis-memory">{{ $stats['redis_memory'] }}</h4>
<small class="text-muted">Redis Memory</small>
</div>
</div>
</div>
<div class="col-md-4">
<div class="card h-100">
<div class="card-header py-2">
<h2 class="card-title mb-0">Jobs Processed</h2>
</div>
<div class="card-body">
<h4 id="processed-today">{{ $stats['processed_today'] }}</h4>
<small class="text-muted">Today</small>
</div>
</div>
</div>
</div>
<div class="row mt-3">
<div class="col-12">
<div class="card">
<div class="card-header py-2">
<h2 class="card-title mb-0">Queue Management</h2>
</div>
<div class="card-body">
<div class="d-flex flex-wrap gap-2" role="group" aria-label="Queue management actions">
<button type="button" class="btn btn-warning btn-sm" onclick="clearQueue('default')">
<i class="fas fa-trash"></i> Clear Default
</button>
<button type="button" class="btn btn-warning btn-sm" onclick="clearQueue('high')">
<i class="fas fa-trash"></i> Clear High
</button>
<button type="button" class="btn btn-warning btn-sm" onclick="clearQueue('low')">
<i class="fas fa-trash"></i> Clear Low
</button>
<button type="button" class="btn btn-danger btn-sm" onclick="clearQueue()">
<i class="fas fa-trash"></i> Clear All
</button>
<span class="vr mx-1 d-none d-md-block"></span>
<button type="button" class="btn btn-success btn-sm" onclick="retryFailedJobs()">
<i class="fas fa-redo"></i> Retry Failed
</button>
<button type="button" class="btn btn-info btn-sm" onclick="startWorker()">
<i class="fas fa-play"></i> Start Worker
</button>
<button type="button" class="btn btn-secondary btn-sm" onclick="stopWorkers()">
<i class="fas fa-stop"></i> Stop Workers
</button>
</div>
</div>
</div>
</div>
</div>
<div class="row mt-3">
<div class="col-12">
<div class="card">
<div class="card-header py-2">
<h2 class="card-title mb-0">Recent Failed Jobs</h2>
</div>
<div class="card-body">
<div class="table-responsive">
<table class="table table-striped table-hover align-middle mb-0" id="failed-jobs-table">
<thead>
<tr>
<th>ID</th>
<th>Queue</th>
<th>Failed At</th>
<th>Exception</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
</tbody>
</table>
</div>
</div>
</div>
</div>
</div>
</div>
</section>
@endsection
@section('javascript')
<script>
setInterval(refreshStats, 5000);
function refreshStats() {
fetch('/queue/stats')
.then(response => response.json())
.then(data => {
if (data.success) {
updateStats(data.data.stats);
updateHealth(data.data.health);
}
})
.catch(error => {
console.error('Error refreshing stats:', error);
});
}
function updateStats(stats) {
document.getElementById('default-queue').textContent = stats.default;
document.getElementById('high-queue').textContent = stats.high;
document.getElementById('low-queue').textContent = stats.low;
document.getElementById('failed-jobs').textContent = stats.failed;
document.getElementById('redis-memory').textContent = stats.redis_memory;
document.getElementById('processed-today').textContent = stats.processed_today;
const progressBar = document.getElementById('cache-hit-rate');
progressBar.style.width = stats.cache_hit_rate + '%';
progressBar.textContent = stats.cache_hit_rate + '%';
if (stats.cache_hit_rate >= 80) {
progressBar.className = 'progress-bar bg-success';
} else if (stats.cache_hit_rate >= 60) {
progressBar.className = 'progress-bar bg-warning';
} else {
progressBar.className = 'progress-bar bg-danger';
}
}
function updateHealth(health) {
const healthElement = document.getElementById('health-status');
const statusClass = health.status === 'healthy' ? 'success' :
(health.status === 'warning' ? 'warning' : 'danger');
healthElement.className = `alert alert-${statusClass}`;
healthElement.innerHTML = `
<h5><i class="fas fa-heartbeat"></i> System Health: ${health.status.charAt(0).toUpperCase() + health.status.slice(1)}</h5>
${health.issues && health.issues.length > 0 ?
'<ul class="mb-0">' + health.issues.map(issue => `<li>${issue}</li>`).join('') + '</ul>' :
''
}
`;
}
function clearQueue(queue = null) {
const message = queue ? `Clear ${queue} queue?` : 'Clear all queues?';
if (confirm(message)) {
fetch('/queue/clear', {
method: 'POST',
headers: {
'Content-Type': 'application/json',
'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
},
body: JSON.stringify({
queue: queue
})
})
.then(response => response.json())
.then(data => {
if (data.success) {
alert(data.message);
refreshStats();
} else {
alert('Error: ' + data.message);
}
})
.catch(error => {
console.error('Error clearing queue:', error);
alert('Error clearing queue');
});
}
}
function retryFailedJobs() {
if (confirm('Retry all failed jobs?')) {
fetch('/queue/retry', {
method: 'POST',
headers: {
'Content-Type': 'application/json',
'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
}
})
.then(response => response.json())
.then(data => {
if (data.success) {
alert(data.message);
refreshStats();
} else {
alert('Error: ' + data.message);
}
})
.catch(error => {
console.error('Error retrying jobs:', error);
alert('Error retrying jobs');
});
}
}
function startWorker() {
const queue = prompt('Enter queue name (default: default):', 'default');
if (queue) {
fetch('/queue/start-worker', {
method: 'POST',
headers: {
'Content-Type': 'application/json',
'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
},
body: JSON.stringify({
queue: queue
})
})
.then(response => response.json())
.then(data => {
if (data.success) {
alert(data.message);
} else {
alert('Error: ' + data.message);
}
})
.catch(error => {
console.error('Error starting worker:', error);
alert('Error starting worker');
});
}
}
function stopWorkers() {
if (confirm('Stop all workers?')) {
fetch('/queue/stop-workers', {
method: 'POST',
headers: {
'Content-Type': 'application/json',
'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
}
})
.then(response => response.json())
.then(data => {
if (data.success) {
alert(data.message);
} else {
alert('Error: ' + data.message);
}
})
.catch(error => {
console.error('Error stopping workers:', error);
alert('Error stopping workers');
});
}
}
function testQueue() {
const message = prompt('Enter test message:', 'Test notification from CorePOS');
if (message) {
fetch('/queue/test', {
method: 'POST',
headers: {
'Content-Type': 'application/json',
'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
},
body: JSON.stringify({
message: message
})
})
.then(response => response.json())
.then(data => {
if (data.success) {
alert(data.message);
refreshStats();
} else {
alert('Error: ' + data.message);
}
})
.catch(error => {
console.error('Error testing queue:', error);
alert('Error testing queue');
});
}
}
document.addEventListener('DOMContentLoaded', function() {
loadFailedJobs();
});
function loadFailedJobs() {
fetch('/queue/failed-jobs')
.then(response => response.json())
.then(data => {
if (data.success) {
updateFailedJobsTable(data.data);
}
})
.catch(error => {
console.error('Error loading failed jobs:', error);
});
}
function updateFailedJobsTable(jobs) {
const tbody = document.querySelector('#failed-jobs-table tbody');
tbody.innerHTML = '';
jobs.forEach(job => {
const row = document.createElement('tr');
row.innerHTML = `
<td>${job.id}</td>
<td>${job.queue}</td>
<td>${new Date(job.failed_at).toLocaleString()}</td>
<td>${job.exception.substring(0, 50)}...</td>
<td>
<button type="button" class="btn btn-sm btn-success" onclick="retryJob(${job.id})" title="Reintentar" aria-label="Reintentar trabajo ${job.id}">
<i class="fas fa-redo"></i>
</button>
<button type="button" class="btn btn-sm btn-danger" onclick="deleteJob(${job.id})" title="Eliminar" aria-label="Eliminar trabajo ${job.id}">
<i class="fas fa-trash"></i>
</button>
</td>
`;
tbody.appendChild(row);
});
}
function retryJob(jobId) {
if (confirm('Retry this job?')) {
fetch('/queue/retry', {
method: 'POST',
headers: {
'Content-Type': 'application/json',
'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
},
body: JSON.stringify({
job_id: jobId
})
})
.then(response => response.json())
.then(data => {
if (data.success) {
alert(data.message);
loadFailedJobs();
refreshStats();
} else {
alert('Error: ' + data.message);
}
})
.catch(error => {
console.error('Error retrying job:', error);
alert('Error retrying job');
});
}
}
function deleteJob(jobId) {
if (confirm('Delete this failed job?')) {
fetch(`/queue/failed-jobs/${jobId}`, {
method: 'DELETE',
headers: {
'Content-Type': 'application/json',
'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
}
})
.then(response => response.json())
.then(data => {
if (data.success) {
alert(data.message);
loadFailedJobs();
refreshStats();
} else {
alert('Error: ' + data.message);
}
})
.catch(error => {
console.error('Error deleting job:', error);
alert('Error deleting job');
});
}
}
</script>
@endsection
