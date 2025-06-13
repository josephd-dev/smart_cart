<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waitlists</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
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
                            <div id="loadingState" class="flex justify-center items-center py-8">
                                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
                            </div>

                            <div id="emptyState" class="hidden text-center py-12">
                                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                </svg>
                                <h3 class="mt-2 text-sm font-medium text-gray-900">No waitlists</h3>
                                <p class="mt-1 text-sm text-gray-500">There are no items in the waitlist at the moment.
                                </p>
                            </div>

                            <table id="waitlistTable" class="min-w-full divide-y divide-gray-200 hidden">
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
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200" id="waitlistTableBody">
                                    <!-- Data will be populated here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @push('scripts')
            <script>
                async function fetchWaitlists() {
                    const loadingState = document.getElementById('loadingState');
                    const emptyState = document.getElementById('emptyState');
                    const waitlistTable = document.getElementById('waitlistTable');
                    const tableBody = document.getElementById('waitlistTableBody');

                    try {
                        const response = await fetch('/waitlists');
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        const data = await response.json();

                        loadingState.classList.add('hidden');

                        if (data.error || !data.data || data.data.length === 0) {
                            emptyState.classList.remove('hidden');
                            return;
                        }

                        waitlistTable.classList.remove('hidden');
                        tableBody.innerHTML = '';

                        data.data.forEach(item => {
                            const row = document.createElement('tr');
                            row.className = 'hover:bg-gray-50';

                            row.innerHTML = `
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">${item.customer.shopify_name || 'N/A'}</div>
                                <div class="text-sm text-gray-500">${item.customer.facebook_name || 'N/A'}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900">${item.product?.title || 'N/A'}</div>
                                <div class="text-sm text-gray-500">Product ID: ${item.shopify_product_id}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                ${new Date(item.created_at).toLocaleString()}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                    ${item.customer.level || 'N/A'}
                                </span>
                            </td>
                        `;

                            tableBody.appendChild(row);
                        });
                    } catch (error) {
                        console.error('Error fetching waitlists:', error);
                        loadingState.classList.add('hidden');
                        emptyState.classList.remove('hidden');
                    }
                }

                // Fetch waitlists when the page loads
                document.addEventListener('DOMContentLoaded', fetchWaitlists);
            </script>
        @endpush
    </x-app-layout>
</body>

</html>
