@extends('queue-control::layout')

@section('title', 'Jobs - Queue Control')

@section('content')
<div x-data="jobsPage()">
    <!-- Header -->
    <div class="mb-6 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Jobs</h1>
            <p class="text-sm text-gray-500">Monitor and manage job execution</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white shadow rounded-lg p-4 mb-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Job Class</label>
                <select name="job_class" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <option value="">All Classes</option>
                    @foreach($jobClasses as $class)
                    <option value="{{ $class }}" {{ request('job_class') == $class ? 'selected' : '' }}>
                        {{ class_basename($class) }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Queue</label>
                <select name="queue" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <option value="">All Queues</option>
                    @foreach($queueNames as $q)
                    <option value="{{ $q }}" {{ request('queue') == $q ? 'selected' : '' }}>{{ $q }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Status</label>
                <select name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <option value="">All Statuses</option>
                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    <option value="processing" {{ request('status') == 'processing' ? 'selected' : '' }}>Processing</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Period</label>
                <select name="period" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <option value="1" {{ request('period', '24') == '1' ? 'selected' : '' }}>Last hour</option>
                    <option value="24" {{ request('period', '24') == '24' ? 'selected' : '' }}>Last 24 hours</option>
                    <option value="168" {{ request('period') == '168' ? 'selected' : '' }}>Last 7 days</option>
                    <option value="720" {{ request('period') == '720' ? 'selected' : '' }}>Last 30 days</option>
                </select>
            </div>

            <div class="flex items-end">
                <button type="submit" class="w-full bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Stats Summary -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Total</p>
            <p class="text-2xl font-bold">{{ number_format($stats['total']) }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Completed</p>
            <p class="text-2xl font-bold text-green-600">{{ number_format($stats['completed']) }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Failed</p>
            <p class="text-2xl font-bold text-red-600">{{ number_format($stats['failed']) }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Cancelled</p>
            <p class="text-2xl font-bold text-yellow-600">{{ number_format($stats['cancelled']) }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Success Rate</p>
            <p class="text-2xl font-bold text-indigo-600">{{ $stats['success_rate'] }}%</p>
        </div>
    </div>

    <!-- Cancel by Class -->
    @if(request('job_class'))
    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="font-medium text-yellow-800">Cancel all pending jobs of this type?</p>
                <p class="text-sm text-yellow-700">This will cancel all pending {{ class_basename(request('job_class')) }} jobs</p>
            </div>
            <button @click="cancelByClass('{{ request('job_class') }}')"
                    class="bg-yellow-600 text-white px-4 py-2 rounded-md hover:bg-yellow-700">
                Cancel All
            </button>
        </div>
    </div>
    @endif

    <!-- Jobs Table -->
    <div class="bg-white shadow rounded-lg overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Job</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Queue</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">When</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($jobs as $job)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">{{ class_basename($job->job_class) }}</div>
                        <div class="text-xs text-gray-500">{{ Str::limit($job->uuid, 12) }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $job->queue }}</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                            @if($job->status === 'completed') bg-green-100 text-green-800
                            @elseif($job->status === 'failed') bg-red-100 text-red-800
                            @elseif($job->status === 'cancelled') bg-yellow-100 text-yellow-800
                            @elseif($job->status === 'processing') bg-blue-100 text-blue-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ ucfirst($job->status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $job->duration_for_humans ?? '-' }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $job->created_at->diffForHumans() }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                        @if($job->status === 'pending' || $job->status === 'processing')
                        <button @click="cancelJob('{{ $job->uuid }}')"
                                class="text-red-600 hover:text-red-900">
                            Cancel
                        </button>
                        @elseif($job->status === 'failed' && $job->exception_message)
                        <button @click="showError = '{{ addslashes($job->exception_message) }}'"
                                class="text-indigo-600 hover:text-indigo-900">
                            View Error
                        </button>
                        @else
                        -
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">
                        No jobs found for the selected filters
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $jobs->withQueryString()->links() }}
    </div>

    <!-- Error Modal -->
    <div x-show="showError" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="fixed inset-0 bg-black opacity-50" @click="showError = null"></div>
            <div class="relative bg-white rounded-lg shadow-xl max-w-2xl w-full p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Error Details</h3>
                <pre class="bg-gray-100 p-4 rounded text-sm overflow-auto max-h-96" x-text="showError"></pre>
                <button @click="showError = null" class="mt-4 bg-gray-600 text-white px-4 py-2 rounded-md hover:bg-gray-700">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function jobsPage() {
    return {
        showError: null,

        async cancelJob(uuid) {
            if (!confirm('Cancel this job?')) return;

            try {
                const response = await fetch(`{{ url(config('queue-control.route_prefix', 'api/queue-control')) }}/jobs/cancel`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ uuid: uuid })
                });

                const data = await response.json();
                alert(data.message);
                window.location.reload();
            } catch (error) {
                alert('Error: ' + error.message);
            }
        },

        async cancelByClass(jobClass) {
            if (!confirm(`Cancel ALL pending jobs of type "${jobClass.split('\\').pop()}"?`)) return;

            try {
                const response = await fetch(`{{ url(config('queue-control.route_prefix', 'api/queue-control')) }}/jobs/cancel-by-class`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ job_class: jobClass })
                });

                const data = await response.json();
                alert(data.message);
                window.location.reload();
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }
    }
}
</script>
@endpush
