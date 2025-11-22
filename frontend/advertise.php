<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advertise With Us - The Power Politics</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <style>
      /* Your custom styles */
      .top-bar { background: #00AEEF !important ; }
    </style>
</head>
<body class="bg-gray-100">

    <?php 
      // Ensure the path is correct based on your file structure
      include '../news-api/includes/navbar.php'; 
    ?>

    <main>
        <div class="bg-white">
            <div class="max-w-7xl mx-auto py-16 px-4 sm:px-6 lg:px-8 text-center">
                <h1 class="text-4xl font-extrabold font-serif text-gray-900 sm:text-5xl lg:text-6xl">
                    Partner with The Power Politics
                </h1>
                <p class="mt-4 text-xl text-gray-600">
                    Connect with an engaged and influential audience passionate about politics, society, and global affairs.
                </p>
            </div>
        </div>

        <div class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
            <div class="bg-sky-50 shadow-xl rounded-lg p-8 md:p-12 border border-sky-200">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-12">

                    <div class="md:col-span-2">
                        <h2 class="text-3xl font-bold text-gray-900">Reach the Decision-Makers of Today and Tomorrow</h2>
                        <p class="mt-4 text-lg text-gray-700">
                            The Power Politics is a premier destination for in-depth analysis and unbiased reporting on the political landscape. Our readers are educated, affluent, and hold influential positions in business, government, and academia. They don't just consume news—they analyze it, debate it, and act on it.
                        </p>
                        
                        <h3 class="text-2xl font-bold text-gray-900 mt-10">Our Advertising Solutions</h3>
                        <ul class="mt-4 space-y-6 text-lg text-gray-700">
                            <li class="flex items-start">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 mr-3 text-sky-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                <span><span class="font-semibold">Display Advertising:</span> Premium placements across our website, optimized for high visibility.</span>
                            </li>
                             <li class="flex items-start">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 mr-3 text-sky-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3h3m-3 4h3m-3 4h3m-3 4h3" /></svg>
                                <span><span class="font-semibold">Sponsored Content:</span> Collaborate with our team to create compelling native articles that resonate with our audience.</span>
                            </li>
                            <li class="flex items-start">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 mr-3 text-sky-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                <span><span class="font-semibold">Newsletter Sponsorship:</span> Reach our dedicated subscribers directly in their inbox with placements in our newsletters.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="bg-white rounded-lg p-6 border border-gray-200 shadow-sm">
                        <h3 class="text-2xl font-bold text-gray-900">Audience at a Glance</h3>
                        <div class="mt-4 space-y-4">
                            <div>
                                <p class="font-semibold text-gray-800">Politically Engaged</p>
                                <p class="text-gray-600">Actively follow news on governance, elections, and world affairs.</p>
                            </div>
                            <div class="border-t border-gray-100 pt-4">
                                <p class="font-semibold text-gray-800">Educated Professionals</p>
                                <p class="text-gray-600">A high concentration of readers with graduate and post-graduate degrees.</p>
                            </div>
                             <div class="border-t border-gray-100 pt-4">
                                <p class="font-semibold text-gray-800">Influential Consumers</p>
                                <p class="text-gray-600">Decision-makers in their households and workplaces.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-16 border-t border-sky-200 pt-10">
                    <h2 class="text-3xl font-bold text-center text-gray-900">Let's Get Started</h2>
                    <p class="mt-2 text-lg text-center text-gray-600">
                        Fill out the form below or email us at <a href="mailto:advertising@thepowerpolitics.com" class="text-blue-600 hover:underline">advertising@thepowerpolitics.com</a>.
                    </p>
                    
                    <form action="#" method="POST" class="mt-8 max-w-xl mx-auto">
                        <div class="grid grid-cols-1 gap-y-6 sm:grid-cols-2 sm:gap-x-8">
                            <div>
                                <label for="full-name" class="block text-sm font-medium text-gray-700">Full Name</label>
                                <input type="text" name="full-name" id="full-name" autocomplete="name" required class="mt-1 py-3 px-4 block w-full shadow-sm focus:ring-blue-500 focus:border-blue-500 border-gray-300 rounded-md">
                            </div>
                            <div>
                                <label for="company" class="block text-sm font-medium text-gray-700">Company</label>
                                <input type="text" name="company" id="company" autocomplete="organization" required class="mt-1 py-3 px-4 block w-full shadow-sm focus:ring-blue-500 focus:border-blue-500 border-gray-300 rounded-md">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                                <input id="email" name="email" type="email" autocomplete="email" required class="mt-1 py-3 px-4 block w-full shadow-sm focus:ring-blue-500 focus:border-blue-500 border-gray-300 rounded-md">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="message" class="block text-sm font-medium text-gray-700">Message</label>
                                <textarea id="message" name="message" rows="4" required class="mt-1 py-3 px-4 block w-full shadow-sm focus:ring-blue-500 focus:border-blue-500 border border-gray-300 rounded-md"></textarea>
                            </div>
                        </div>
                        <div class="mt-8 text-center">
                            <button type="submit" class="inline-flex items-center justify-center px-10 py-3 border border-transparent text-base font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-300">
                                Send Inquiry
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <?php 
      // Ensure the path is correct based on your file structure
      include '../news-api/includes/footer.php'; 
    ?>

</body>
</html>