<?php // news-api/includes/navbar.php ?>
<style>
  /* Your custom background color */
  .top-bar { background: #00AEEF !important ; }
  /* Smooth transition for mobile menu visibility */
  #mobile-menu { transition: max-height 0.3s ease-in-out; }
</style>

<nav class="bg-white border-b border-gray-200 sticky top-0 z-50">
  <!-- Top bar with Logo and controls -->
  <div class="top-bar">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex justify-between items-center py-3">
        
        <!-- Logo -->
        <div class="flex items-center">
          <a href="/frontend/index.php" class="text-2xl font-bold font-serif text-black">
            The Power Politics
          </a>
        </div>
        
        <!-- Right section (Desktop) -->
        <div class="hidden md:flex items-center gap-6">
          <a href="/news-api/admin/login.php" class="text-sm font-semibold text-gray-800 hover:underline">LOG IN</a>
          <button class="text-gray-800 hover:text-black" aria-label="Search">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
          </button>
        </div>

        <!-- Hamburger Button (Mobile) -->
        <div class="md:hidden">
          <button id="hamburger-button" class="text-black" aria-label="Open Menu">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Desktop Bottom Menu -->
  <div class="border-t border-gray-200 bg-white hidden md:block">
    <div class="max-w-7xl mx-auto px-4 flex justify-center flex-wrap gap-x-6 gap-y-2 text-sm font-semibold py-2">
      <a href="/frontend/index.php" class="hover:text-red-600">होम</a>
      <a href="/frontend/governmentaffairs.php" class="hover:text-red-600">राजकाज</a>
      <a href="/frontend/elections.php" class="hover:text-red-600">चुनाव </a>
      <a href="/frontend/personality.php" class="hover:text-red-600">शख़्सियत</a>
      <a href="/frontend/world.php" class="hover:text-red-600">दुनिया</a>
      <a href="/frontend/market.php" class="hover:text-red-600">बाज़ार</a>
      <a href="/frontend/culture.php" class="hover:text-red-600">संस्कृति</a>
      <a href="/frontend/society.php" class="hover:text-red-600">समाज</a>
      <a href="/frontend/analysis.php" class="hover:text-red-600">विश्लेषण</a>
      <a href="/frontend/astro.php" class="hover:text-red-600">ज्योतिष</a>
      <a href="/frontend/contact.php" class="hover:text-red-600">संपर्क</a>
    </div>
  </div>

  <!-- Mobile Menu (hidden by default) -->
  <div id="mobile-menu" class="bg-white border-t border-gray-200 md:hidden overflow-hidden max-h-0">
    <div class="px-4 py-3 space-y-3">
      <a href="/frontend/index.php" class="block text-gray-700 hover:text-red-600">होम</a>
      <a href="/frontend/governmentaffairs.php" class="block text-gray-700 hover:text-red-600">राजकाज</a>
      <a href="/frontend/elections.php" class="block text-gray-700 hover:text-red-600">चुनाव </a>
      <a href="/frontend/personality.php" class="block text-gray-700 hover:text-red-600">शख़्सियत</a>
      <a href="/frontend/world.php" class="block text-gray-700 hover:text-red-600">दुनिया</a>
      <a href="/frontend/market.php" class="block text-gray-700 hover:text-red-600">बाज़ार</a>
      <a href="/frontend/culture.php" class="block text-gray-700 hover:text-red-600">संस्कृति</a>
      <a href="/frontend/society.php" class="block text-gray-700 hover:text-red-600">समाज</a>
      <a href="/frontend/analysis.php" class="block text-gray-700 hover:text-red-600">विश्लेषण</a>
      <a href="/frontend/astro.php" class="block text-gray-700 hover:text-red-600">ज्योतिष</a>
      <a href="/frontend/contact.php" class="block text-gray-700 hover:text-red-600">संपर्क</a>
      <a href="/news-api/admin/login.php" class="block text-gray-700 hover:underline pt-3 border-t mt-3">LOG IN</a>
    </div>
  </div>
</nav>

<script>
  // Wait for the document to be fully loaded before running the script
  document.addEventListener('DOMContentLoaded', function () {
    const hamburgerButton = document.getElementById('hamburger-button');
    const mobileMenu = document.getElementById('mobile-menu');

    if (hamburgerButton && mobileMenu) {
      hamburgerButton.addEventListener('click', function() {
        // Check if the menu is currently expanded
        const isExpanded = mobileMenu.style.maxHeight && mobileMenu.style.maxHeight !== '0px';
        
        // If it's expanded, collapse it. Otherwise, expand it to its full scrollable height.
        mobileMenu.style.maxHeight = isExpanded ? '0px' : mobileMenu.scrollHeight + 'px';
      });
    }
  });
</script>

