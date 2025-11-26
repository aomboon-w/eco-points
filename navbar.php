<nav class="backdrop-blur-md  fixed top-0 w-full z-50">

    <div class="container mx-auto px-6 py-4 flex justify-between items-center">
        <a href="index.php" class="text-2xl font-bold text-gray-900 tracking-wider">
            <span class="text-green-700">ECO</span>POINTS
        </a>
        
        <ul class="hidden lg:flex flex-grow justify-center space-x-10 text-sm font-medium text-gray-700">
            <li><a href="index.php" class="hover:text-green-700 transition">Home</a></li>
            <li><a href="leaderboard.php" class="hover:text-green-700 transition">Leaderboard</a></li>
            <?php if(isset($_SESSION['user_id'])): ?>
                <li><a href="profile.php" class="hover:text-green-700 transition">Profile</a></li>
                <li><a href="reward.php" class="hover:text-green-700 transition">Reward</a></li>
                <li><a href="redeem_history.php" class="hover:text-green-700 transition">Redeemed</a></li>
                <li><a href="announcements.php" class="hover:text-green-700 transition">Announcements</a></li>
            <?php endif; ?>
        </ul>

        <div class="flex items-center space-x-4 text-sm font-medium">
            <?php if(isset($_SESSION['user_id'])): ?>
                <span class="text-gray-500 hidden md:block">สวัสดี, <?php echo htmlspecialchars($_SESSION['username']); ?></span>

                <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs font-bold shadow-sm">
                    <?php echo number_format($_SESSION['points']); ?> Pts
                </span>

                <a href="logout.php" class="text-gray-700 hover:text-red-700 transition flex items-center gap-1">
                    Log out <i class="fas fa-arrow-right text-xs"></i>
                </a>
                        <button id="menu-toggle" class="text-gray-700 focus:outline-none md:hidden">
                        <i class="fas fa-bars text-xl"></i>
                        </button>

                        <div id="mobile-menu" class="hidden absolute top-full left-0 w-full bg-white shadow-lg md:hidden z-40 p-4 border-t">
                        <a href="index.php" class="block py-2 text-gray-700 hover:bg-gray-100 rounded-md">Home</a>
                        <a href="leaderboard.php" class="block py-2 text-gray-700 hover:bg-gray-100 rounded-md">Leaderboard</a>
                        <a href="profile.php" class="block py-2 text-gray-700 hover:bg-gray-100 rounded-md">Profile</a>
                        <a href="reward.php" class="block py-2 text-gray-700 hover:bg-gray-100 rounded-md">Reward</a>
                        <a href="redeem_history.php" class="block py-2 text-gray-700 hover:bg-gray-100 rounded-md">Redeemed</a>
                        <a href="announcements.php" class="block py-2 text-gray-700 hover:bg-gray-100 rounded-md">Announcements</a>
                        </div>
                        
            <?php else: ?>
                <a href="#" onclick="document.getElementById('loginModal').classList.remove('hidden'); return false;" 
                class="text-gray-700 hover:text-green-700 transition flex items-center gap-1">
                    Log In <i class="fas fa-arrow-right text-xs"></i>
                </a>
                <!-- <a href="register.php" class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800 transition shadow-md shadow-green-500/30">
                    Get Started
                </a> -->
                <button onclick="openRegisterModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-green-700 transition">
                    Get Started
                </button>
            <?php endif; ?>
        </div>
    </div>
</nav>