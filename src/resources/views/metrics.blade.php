@extends('queue-control::layout')

@section('title', 'Jobs - Queue Control')

@section('content')
<div x-data="metrics()">
    <div class="mb-6 flex justify-between items-center">
        <h1 class="text-2xl font-bold text-gray-900">Jobs</h1>
    </div>

    <!-- Filters -->
    <div class="bg-white shadow rounded-lg mb-6 p-4">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Status</label>
                <select name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All</option>
                    <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="processing" {{ ($filters['status'] ?? '') === 'processing' ? 'selected' : '' }}>Processing</option>
                    <option value="completed" {{ ($filters['status'] ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="failed" {{ ($filters['status'] ?? '') === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Queue</label>
                <select name="queue" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All</option>
                    @foreach($queues as $queue)
                    <option value="{{ $queue }}" {{ ($filters['queue'] ?? '') === $queue ? 'selected' : '' }}>{{ $queue }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Job Class</label>
                <select name="job_class" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All</option>
                    @foreach($jobClasses as $jobClass)
                    <option value="{{ $jobClass }}" {{ ($filters['job_class'] ?? '') === $jobClass ? 'selected' : '' }}>{{ class_basename($jobClass) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Period</label>
                <select name="hours" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All time</option>
                    <option value="1" {{ ($filters['hours'] ?? '') == '1' ? 'selected' : '' }}>Last 1 hour</option>
                    <option value="6" {{ ($filters['hours'] ?? '') == '6' ? 'selected' : '' }}>Last 6 hours</option>
                    <option value="24" {{ ($filters['hours'] ?? '') == '24' ? 'selected' : '' }}>Last 24 hours</option>
                    <option value="168" {{ ($filters['hours'] ?? '') == '168' ? 'selected' : '' }}>Last 7 days</option>
                </select>
            </div>

            <div class="flex items-end">
                <button type="submit" class="w-full bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Jobs Table -->
    <div class="bg-white shadow rounded-lg overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Job</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Queue</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Memory</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">When</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($metrics as $metric)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900" title="{{ $metric->job_class }}">
                            {{ class_basename($metric->job_class) }}
                        </div>
                        @if($metric->uuid)
                        <div class="text-xs text-gray-400">{{ Str::limit($metric->uuid, 8) }}</div>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $metric->queue }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                            @if($metric->status === 'completed') bg-green-100 text-green-800
                            @elseif($metric->status === 'failed') bg-red-100 text-red-800
                            @elseif($metric->status === 'cancelled') bg-yellow-100 text-yellow-800
                            @elseif($metric->status === 'processing') bg-blue-100 text-blue-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ ucfirst($metric->status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $metric->duration_for_humans ?? '-' }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $metric->memory_for_humans ?? '-' }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $metric->created_at->diffForHumans() }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        @if($metric->status === 'pending' && $metric->uuid)
                        <button @click="cancelJob('{{ $metric->uuid }}')"
                                class="text-red-600 hover:text-red-900">
                            Cancel
                        </button>
                        @endif
                        @if($metric->exception_message)
                        <button @click="showError = '{{ addslashes($metric->exception_message) }}'"
                                class="text-indigo-600 hover:text-indigo-900">
                            View Error
                        </button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">
                        No jobs found
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $metrics->withQueryString()->links() }}
    </div>

    <!-- Error Modal -->
    <div x-show="showError" x-cloak
         class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full"
         @click.self="showError = null">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900">Error Details</h3>
                <p class="mt-2 text-sm text-red-600" x-text="showError"></p>
                <div class="mt-4">
                    <button @click="showError = null"
                            class="w-full bg-gray-200 text-gray-800 px-4 py-2 rounded-md hover:bg-gray-300">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function metrics() {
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
                    body: JSON.stringify({ uuid })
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
