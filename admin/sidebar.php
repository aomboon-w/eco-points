<?php 
// ดึงชื่อไฟล์ปัจจุบันเพื่อใช้สำหรับ Active State
$current_page = basename($_SERVER['PHP_SELF']);
?>

<aside class="w-64 bg-gray-900 text-gray-200 h-screen p-5 fixed left-0 top-0 overflow-y-auto shadow-2xl z-50">
    <div class="flex items-center gap-3 mb-3 text-2xl font-extrabold text-white pb-4">
        <i class="fas fa-user-shield text-green-400"></i> ECOPOINTS ADMIN
    </div>

    <nav class="space-y-2 text-sm">
        
        <p class="text-gray-400 text-xs uppercase font-bold mb-2 px-3 pt-2">MAIN</p>
        
        <a href="index.php" class="flex items-center gap-3 p-3 font-bold rounded-lg hover:bg-gray-700 transition 
            <?php echo $current_page == 'index.php' ? 'bg-gray-700 text-purple-400 shadow-inner' : 'text-gray-200'; ?>">
            <i class="fas fa-chart-pie w-5 text-center <?php echo $current_page == 'index.php' ? 'text-purple-400' : 'text-gray-400'; ?>"></i> DASHBOARD
        </a>
        <a href="announcements.php" class="flex items-center gap-3 p-3 font-bold rounded-lg hover:bg-gray-700 transition 
            <?php echo $current_page == 'announcements.php' ? 'bg-gray-700 text-purple-400 shadow-inner' : 'text-gray-200'; ?>">
            <i class="fas fa-bullhorn w-5 text-center <?php echo $current_page == 'announcements.php' ? 'text-purple-400' : 'text-gray-400'; ?>"></i> ANNOUNCEMENTS
        </a>

        


        <p class="text-gray-400 text-xs uppercase font-bold mt-6 mb-2 px-3">REWARD</p>
        
        <a href="reward_manage.php" class="flex items-center gap-3 p-3 font-bold rounded-lg hover:bg-gray-700 transition 
            <?php echo $current_page == 'reward_manage.php' ? 'bg-gray-700 text-yellow-400 shadow-inner' : 'text-gray-200'; ?>">
            <i class="fas fa-trophy w-5 text-center <?php echo $current_page == 'reward_manage.php' ? 'text-yellow-400' : 'text-gray-400'; ?>"></i> REWARD
        </a>
        
        <a href="redeem_manage_all.php" class="flex items-center gap-3 p-3 font-bold rounded-lg hover:bg-gray-700 transition 
            <?php echo $current_page == 'redeem_manage_all.php' ? 'bg-gray-700 text-yellow-400 shadow-inner' : 'text-gray-200'; ?>">
            <i class="fas fa-box-open w-5 text-center <?php echo $current_page == 'redeem_manage_all.php' ? 'text-yellow-400' : 'text-gray-400'; ?>"></i> REDEEM
        </a>

        <p class="text-gray-400 text-xs uppercase font-bold mt-6 mb-2 px-3">MANAGEMENT</p>

        <a href="types.php" class="flex items-center gap-3 p-3 font-bold rounded-lg hover:bg-gray-700 transition 
            <?php echo $current_page == 'types.php' ? 'bg-gray-700 text-green-400 shadow-inner' : 'text-gray-200'; ?>">
            <i class="fas fa-tags w-5 text-center <?php echo $current_page == 'types.php' ? 'text-green-400' : 'text-gray-400'; ?>"></i> ACTIVITY TYPES
        </a>

        <a href="users.php" class="flex items-center gap-3 p-3 font-bold rounded-lg hover:bg-gray-700 transition 
            <?php echo $current_page == 'users.php' ? 'bg-gray-700 text-green-400 shadow-inner' : 'text-gray-200'; ?>">
            <i class="fas fa-users w-5 text-center <?php echo $current_page == 'users.php' ? 'text-green-400' : 'text-gray-400'; ?>"></i> USERS
        </a>

        <a href="activities.php" class="flex items-center gap-3 p-3 font-bold rounded-lg hover:bg-gray-700 transition 
            <?php echo $current_page == 'activities.php' || $current_page == 'activity_detail.php' ? 'bg-gray-700 text-green-400 shadow-inner' : 'text-gray-200'; ?>">
            <i class="fas fa-check-circle w-5 text-center <?php echo $current_page == 'activities.php' || $current_page == 'activity_detail.php' ? 'text-green-400' : 'text-gray-400'; ?>"></i> ACTIVITY
        </a>

        <p class="text-gray-400 text-xs uppercase font-bold mt-6 mb-2 px-3">PROFILE</p>

        <a href="profile.php" class="flex items-center gap-3 p-3 font-bold rounded-lg hover:bg-gray-700 transition 
            <?php echo $current_page == 'profile.php' ? 'bg-gray-700 text-blue-400 shadow-inner' : 'text-gray-200'; ?>">
            <i class="fas fa-user-cog w-5 text-center <?php echo $current_page == 'profile.php' ? 'text-blue-400' : 'text-gray-400'; ?>"></i> PROFILE
        </a>
        
        <div class="mt-8 pt-4 border-t border-gray-600">
            <a href="../logout.php" class="flex items-center gap-3 p-3 text-red-400 font-bold hover:bg-red-800/30 hover:text-red-300 rounded-lg transition">
                <i class="fas fa-sign-out-alt w-5 text-center"></i> Sign out
            </a>
        </div>
    </nav>
</aside>