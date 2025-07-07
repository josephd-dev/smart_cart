<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waitlists</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>

<body class="bg-gray-100">
    <x-app-layout>
        <x-slot name="header">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Waitlists') }}
            </h2>
        </x-slot>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
                    <div class="p-6">
                        <div class="overflow-x-auto">
                            @if (empty($waitlists))
                                <div class="text-center py-12">
                                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                    </svg>
                                    <h3 class="mt-2 text-sm font-medium text-gray-900">No waitlists</h3>
                                    <p class="mt-1 text-sm text-gray-500">There are no items in the waitlist at the
                                        moment.</p>
                                </div>
                            @else
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th scope="col"
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Customer</th>
                                            <th scope="col"
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Product</th>
                                            <th scope="col"
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Added On</th>
                                            <th scope="col"
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Customer Level</th>
                                            <th scope="col"
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        @foreach ($waitlists as $item)
                                            <tr class="hover:bg-gray-50" id="waitlist-row-{{ $item['waitlist_id'] }}">
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <div class="text-sm font-medium text-gray-900">
                                                        {{ $item['customer']['shopify_name'] ?? 'N/A' }}</div>
                                                    <div class="text-sm text-gray-500">
                                                        {{ $item['customer']['facebook_name'] ?? 'N/A' }}</div>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="text-sm text-gray-900">
                                                        {{ $item['product']['title'] ?? 'N/A' }}</div>
                                                    <div class="text-sm text-gray-500">Product ID:
                                                        {{ $item['shopify_product_id'] }}</div>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    {{ \Carbon\Carbon::parse($item['created_at'])->format('M d, Y H:i:s') }}
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <span
                                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                                        {{ $item['customer']['level'] ?? 'N/A' }}
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                    <div class="flex space-x-2">
                                                        <button
                                                            onclick="reserveWaitlistItem({{ $item['waitlist_id'] }})"
                                                            class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs transition duration-150 ease-in-out">
                                                            Reserve
                                                        </button>
                                                        <button
                                                            onclick="deleteWaitlistItem({{ $item['waitlist_id'] }})"
                                                            class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-xs transition duration-150 ease-in-out">
                                                            Delete
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-app-layout>

    <!-- Toast notification container -->
    <div id="toast-container" class="fixed top-4 right-4 z-50"></div>

    <script>
        // Set up CSRF token for AJAX requests
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            const bgColor = type === 'success' ? 'bg-green-500' : 'bg-red-500';

            toast.className =
                `${bgColor} text-white px-6 py-4 rounded-lg shadow-lg mb-2 transition-all duration-300 transform translate-x-0`;
            toast.innerHTML = `
                <div class="flex items-center">
                    <span>${message}</span>
                    <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-white hover:text-gray-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            `;

            document.getElementById('toast-container').appendChild(toast);

            // Auto remove toast after 5 seconds
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.remove();
                }
            }, 5000);
        }

        function deleteWaitlistItem(waitlistId) {
            if (!confirm('Are you sure you want to delete this waitlist item?')) {
                return;
            }

            fetch(`/waitlists/${waitlistId}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        showToast(data.message, 'error');
                    } else {
                        showToast(data.message, 'success');
                        // Remove the row from the table
                        const row = document.getElementById(`waitlist-row-${waitlistId}`);
                        if (row) {
                            row.remove();
                        }

                        // Check if table is empty and reload page if needed
                        const tbody = document.querySelector('tbody');
                        if (tbody && tbody.children.length === 0) {
                            setTimeout(() => {
                                window.location.reload();
                            }, 1000);
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('An error occurred while deleting the waitlist item.', 'error');
                });
        }

        function reserveWaitlistItem(waitlistId) {
            if (!confirm('Are you sure you want to reserve this waitlist item?')) {
                return;
            }

            const button = event.target;
            const originalText = button.textContent;
            button.textContent = 'Reserving...';
            button.disabled = true;

            fetch(`/waitlists/${waitlistId}/reserve`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        showToast(data.message, 'error');
                        button.textContent = originalText;
                        button.disabled = false;
                    } else {
                        showToast(data.message, 'success');
                        // Remove the row from the table as the item has been reserved
                        const row = document.getElementById(`waitlist-row-${waitlistId}`);
                        if (row) {
                            row.remove();
                        }

                        // Check if table is empty and reload page if needed
                        const tbody = document.querySelector('tbody');
                        if (tbody && tbody.children.length === 0) {
                            setTimeout(() => {
                                window.location.reload();
                            }, 1000);
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('An error occurred while reserving the waitlist item.', 'error');
                    button.textContent = originalText;
                    button.disabled = false;
                });
        }
    </script>
</body>

</html>
