@extends('queue-control::layout')

@section('title', 'Queues - Queue Control')

@section('content')
<div x-data="queuesPage()">
    <!-- Header -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Queues</h1>
        <p class="text-sm text-gray-500">Manage and monitor your queues</p>
    </div>

    <!-- Queues Grid -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($queues as $queue)
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-medium text-gray-900">{{ $queue['name'] }}</h3>
                    @if($queue['paused'])
                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Paused</span>
                    @else
                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                    @endif
                </div>

                <div class="mt-4 grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-sm text-gray-500">Pending Jobs</p>
                        <p class="text-2xl font-semibold text-gray-900">{{ number_format($queue['size']) }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Connection</p>
                        <p class="text-sm text-gray-900">{{ $queue['connection'] }}</p>
                    </div>
                </div>

                <!-- Actions -->
                <div class="mt-4 flex space-x-2">
                    @if($queue['paused'])
                    <button @click="resumeQueue('{{ $queue['name'] }}')"
                            class="flex-1 bg-green-600 text-white px-3 py-2 rounded-md text-sm hover:bg-green-700">
                        Resume
                    </button>
                    @else
                    <button @click="pauseQueue('{{ $queue['name'] }}')"
                            class="flex-1 bg-yellow-600 text-white px-3 py-2 rounded-md text-sm hover:bg-yellow-700">
                        Pause
                    </button>
                    @endif
                    <button @click="clearQueue('{{ $queue['name'] }}')"
                            class="flex-1 bg-red-600 text-white px-3 py-2 rounded-md text-sm hover:bg-red-700"
                            {{ $queue['size'] == 0 ? 'disabled' : '' }}>
                        Clear
                    </button>
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-3 text-center py-12">
            <p class="text-gray-500">No queues found</p>
        </div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
function queuesPage() {
    return {
        async pauseQueue(queue) {
            if (!confirm(`Pause queue "${queue}"? Jobs will be held until resumed.`)) return;

            try {
                const response = await fetch(`{{ url(config('queue-control.route_prefix', 'api/queue-control')) }}/queues/${queue}/pause`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });

                const data = await response.json();
                alert(data.message);
                window.location.reload();
            } catch (error) {
                alert('Error: ' + error.message);
            }
        },

        async resumeQueue(queue) {
            try {
                const response = await fetch(`{{ url(config('queue-control.route_prefix', 'api/queue-control')) }}/queues/${queue}/resume`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });

                const data = await response.json();
                alert(data.message);
                window.location.reload();
            } catch (error) {
                alert('Error: ' + error.message);
            }
        },

        async clearQueue(queue) {
            if (!confirm(`Clear ALL jobs from queue "${queue}"? This cannot be undone.`)) return;

            try {
                const response = await fetch(`{{ url(config('queue-control.route_prefix', 'api/queue-control')) }}/queues/${queue}/clear`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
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
