
    <style>
        .spinner {
            border: 4px solid rgba(0, 0, 0, 0.1);
            border-left-color: #6366f1;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>

<x-app-layout>
    <div>
    <x-slot name="header">
        <div class="flex justify-between items-center">

            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Smart Card Activity Logs') }}
            </h2>
            <div id="setting-modal-opener" class="w-7 h-7 cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M12.5 10a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Zm-1.5 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z"/><path fill-rule="evenodd" d="M9.377 2.5c-.926 0-1.676.75-1.676 1.676v.688c0 .056-.043.17-.198.251-.153.08-.303.168-.448.262-.147.097-.268.076-.318.048l-.6-.346a1.676 1.676 0 0 0-2.29.613l-.622 1.08a1.676 1.676 0 0 0 .613 2.289l.648.374c.048.028.124.12.119.29a5.484 5.484 0 0 0 .005.465c.009.175-.07.27-.119.299l-.653.377a1.676 1.676 0 0 0-.613 2.29l.623 1.08a1.676 1.676 0 0 0 2.29.613l.7-.405c.048-.028.166-.048.312.043.115.071.233.139.353.202.155.08.198.195.198.251v.811c0 .926.75 1.676 1.676 1.676h1.246c.926 0 1.676-.75 1.676-1.676v-.81c0-.057.042-.171.197-.252.121-.063.239-.13.354-.202.146-.091.264-.07.312-.043l.7.405a1.676 1.676 0 0 0 2.29-.614l.623-1.08a1.676 1.676 0 0 0-.613-2.289l-.653-.377c-.05-.029-.128-.123-.119-.3a5.494 5.494 0 0 0 .005-.463c-.005-.171.07-.263.12-.291l.647-.374a1.676 1.676 0 0 0 .613-2.29l-.623-1.079a1.676 1.676 0 0 0-2.29-.613l-.6.346c-.049.028-.17.048-.318-.048a5.4 5.4 0 0 0-.448-.262c-.155-.081-.197-.195-.197-.251v-.688c0-.926-.75-1.676-1.676-1.676h-1.246Zm-.176 1.676c0-.097.078-.176.176-.176h1.246c.097 0 .176.079.176.176v.688c0 .728.462 1.298 1.003 1.58.11.058.219.122.323.19.517.337 1.25.458 1.888.09l.6-.346a.176.176 0 0 1 .24.064l.623 1.08a.176.176 0 0 1-.064.24l-.648.374c-.623.36-.888 1.034-.868 1.638a4.184 4.184 0 0 1-.004.337c-.032.615.23 1.31.867 1.677l.653.377a.176.176 0 0 1 .064.24l-.623 1.08a.176.176 0 0 1-.24.065l-.701-.405c-.624-.36-1.341-.251-1.855.069a3.91 3.91 0 0 1-.255.145c-.54.283-1.003.853-1.003 1.581v.811a.176.176 0 0 1-.176.176h-1.246a.176.176 0 0 1-.176-.176v-.81c0-.73-.462-1.3-1.003-1.582a3.873 3.873 0 0 1-.255-.146c-.514-.32-1.23-.428-1.855-.068l-.7.405a.176.176 0 0 1-.241-.065l-.623-1.08a.176.176 0 0 1 .064-.24l.653-.377c.637-.368.899-1.062.867-1.677a3.97 3.97 0 0 1-.004-.337c.02-.604-.245-1.278-.868-1.638l-.648-.374a.176.176 0 0 1-.064-.24l.623-1.08a.176.176 0 0 1 .24-.064l.6.346c.638.368 1.37.247 1.888-.09a3.85 3.85 0 0 1 .323-.19c.54-.282 1.003-.852 1.003-1.58v-.688Z"/></svg>
            </div>
        </div>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            
            <body class="bg-gray-100">

                <div class="container mx-auto p-4">
                    <div id="logs-container" class="bg-white shadow-md rounded-lg py-2">
                        <table class="min-w-full divide-y divide-gray-200">
                            <tbody id="logs-tbody" class="bg-white divide-y divide-gray-200">
                                <!-- Initial static data -->
                                <!-- More data will be appended here -->
                            </tbody>
                        </table>
                        <div id="loading-spinner" class="flex justify-center py-4 hidden">
                            <div class="spinner"></div>
                        </div>
                    </div>
                </div>
                
                </body>
    </div>
</div>


{{-- Modal component --}}
<div id="modal-component" class="hidden fixed top-0 left-0 w-full h-screen bg-black bg-opacity-60 backdrop-blur-sm">
    <div class="w-full h-screen flex justify-center items-center text-white">
            <div class="relative p-4 w-full max-w-md max-h-full">
                <!-- Modal content -->
                <div class="relative bg-white rounded-lg shadow ">
                    <!-- Modal header -->
                    <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t ">
                        <h3 class="text-xl font-semibold text-gray-900 ">
                            Set time is hour for different levels
                        </h3>
                        <button type="button" class="end-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center " data-modal-hide="authentication-modal" id="setting-modal-close">
                            <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                            </svg>
                            <span class="sr-only">Close modal</span>
                        </button>
                    </div>
                    <!-- Modal body -->
                    <div class="p-4 md:p-5">
                        <form class="space-y-4" action="#" id="tiers-form">
                            <div>
                                <label for="tier-1" class="block mb-2 text-sm font-medium text-gray-900 ">Level 1</label>
                                <input type="number" name="tier-1" id="tier-1" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5" placeholder="Numer of hours" min="0"/>
                            </div>
                            <div>
                                <label for="tier-2" class="block mb-2 text-sm font-medium text-gray-900 ">Level 2</label>
                                <input type="number" name="tier-2" id="tier-2" placeholder="Numer of hours" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5"  min="0"/>
                            </div>
                            <div>
                                <label for="tier-3" class="block mb-2 text-sm font-medium text-gray-900 ">Level 3</label>
                                <input type="number" name="tier-3" id="tier-3" placeholder="Numer of hours" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5"  min="0"/>
                            </div>
                            <div>
                                <label for="tier-4" class="block mb-2 text-sm font-medium text-gray-900 ">Level 4</label>
                                <input type="number" name="tier-4" id="tier-4" placeholder="Numer of hours" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5"  min="0"/>
                            </div>
                            <div>
                                <label for="tier-5" class="block mb-2 text-sm font-medium text-gray-900 ">Level 5</label>
                                <input type="number" name="tier-5" id="tier-5" placeholder="Numer of hours" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5"  min="0"/>
                            </div>
                            
                            <button type="submit" class="w-full text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center ">Save</button>
                            
                        </form>
                    </div>
                </div>
            </div>
    </div>
</div>
</div>
</x-app-layout>



<script>
    document.addEventListener('DOMContentLoaded', function () {

        const modalOpenButton = document.getElementById("setting-modal-opener")
        const modalCloseButton = document.getElementById("setting-modal-close")
        const modalComponent = document.getElementById("modal-component")

        document.getElementById('tiers-form').addEventListener('submit', function(event) {
        event.preventDefault(); 
        
        const tier1 = document.getElementById('tier-1').value;
        const tier2 = document.getElementById('tier-2').value;
        const tier3 = document.getElementById('tier-3').value;
        const tier4 = document.getElementById('tier-4').value;
        const tier5 = document.getElementById('tier-5').value;
        
        console.log('Tier 1:', tier1);
        console.log('Tier 2:', tier2);
        console.log('Tier 3:', tier3);
        console.log('Tier 4:', tier4);
        console.log('Tier 5:', tier5);
    });

        modalOpenButton.addEventListener("click", ()=>{
            modalComponent.classList.remove("hidden")
        })
        modalCloseButton.addEventListener("click", ()=>{
            modalComponent.classList.add("hidden")
        })

        const logsTbody = document.getElementById('logs-tbody');
        const loadingSpinner = document.getElementById('loading-spinner');
    
        // Static data to simulate API logs
        const logs = [
            { timestamp: '2024-07-05 12:34:56', user: 'Admin User', action: 'Added a tag', details: 'Tag \'VIP\' added to Customer 1' },
            { timestamp: '2024-07-05 12:36:10', user: 'Admin User', action: 'Updated reservation time', details: 'Reservation time for Customer 2 set to 10:00 AM' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            { timestamp: '2024-07-05 12:40:22', user: 'Admin User', action: 'Removed a tag', details: 'Tag \'New\' removed from Customer 3' },
            // Add more static data as needed
        ];
    
        let page = 0;
        const itemsPerPage = 10;
    
        const fetchLogs = () => {
            loadingSpinner.classList.remove('hidden');
    
            setTimeout(() => {
                const start = page * itemsPerPage;
                const end = start + itemsPerPage;
                const newLogs = logs.slice(start, end);
    
                newLogs.forEach(log => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <div>${log.details}</div>
                            <div>${log.timestamp}</div>
                            
                        </td>
                    `;
                    logsTbody.appendChild(row);
                });
    
                if (newLogs.length < itemsPerPage) {
                    window.removeEventListener('scroll', handleScroll);
                }
    
                loadingSpinner.classList.add('hidden');
                page++;
            }, 1000); // Simulate network delay
        };
    
        const handleScroll = () => {
            const { scrollTop, scrollHeight, clientHeight } = document.documentElement;
    
            if (scrollTop + clientHeight >= scrollHeight - 5) {
                fetchLogs();
            }
        };
    
        window.addEventListener('scroll', handleScroll);
        fetchLogs(); 
    });
    </script>
    