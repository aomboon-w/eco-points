<h1 class="text-3xl font-bold text-gray-800 mb-6">Main Activity</h1>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    
                    <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200 h-fit">
                        <h2 class="text-xl font-bold text-green-900 mb-4 border-b pb-2"><i class="fas fa-paper-plane mr-2"></i> ส่งกิจกรรมใหม่</h2>
                        
                        <form action="submit_activity.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                            <div>
                                <label class="block text-sm text-gray-600">เลือกหมวดหมู่</label>
                                <select name="type_id" required class="w-full mt-1 p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
                                    <?php 
                                    $stmt = $pdo->query("SELECT * FROM activity_types");
                                    while($row = $stmt->fetch()) echo "<option value='{$row['id']}'>{$row['type_name']} (+{$row['point_value']} คะแนน)</option>";
                                    ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600">รายละเอียด</label>
                                <textarea name="description" required placeholder="อธิบายสิ่งที่ทำ..." class="w-full mt-1 p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600">รูปภาพหลักฐาน</label>
                                <input type="file" name="image" required accept="image/*" class="w-full mt-1 text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:bg-green-50 file:text-green-700 hover:file:bg-green-100">
                            </div>
                            <button type="submit" class="w-full bg-green-700 text-white py-3 rounded-lg font-bold hover:bg-green-800 transition shadow-md shadow-green-500/30">ส่งข้อมูล</button>
                        </form>
                    </div>

                    <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                        <h2 class="text-xl font-bold text-green-900 mb-4 border-b pb-2"><i class="fas fa-history mr-2"></i> ประวัติกิจกรรมล่าสุด</h2>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-gray-50 text-gray-600 border-b"><tr><th class="p-3 rounded-l">วันที่</th><th class="p-3">กิจกรรม</th><th class="p-3">คะแนน</th><th class="p-3 rounded-r">สถานะ</th></tr></thead>
                                <tbody>
                                    <?php
                                    $stmt = $pdo->prepare("SELECT a.*, t.type_name, t.point_value FROM activities a JOIN activity_types t ON a.type_id = t.id WHERE a.user_id = ? ORDER BY a.submitted_at DESC LIMIT 10");
                                    $stmt->execute([$_SESSION['user_id']]);
                                    while($row = $stmt->fetch()):
                                        $statusClass = match($row['status']) { 'pending'=>'text-yellow-600 bg-yellow-50', 'approved'=>'text-green-600 bg-green-50', 'rejected'=>'text-red-600 bg-red-50' };
                                    ?>
                                    <tr class="border-b hover:bg-gray-50 transition">
                                        <td class="p-3"><?php echo date('d/m/Y', strtotime($row['submitted_at'])); ?></td>
                                        <td class="p-3 font-medium"><?php echo htmlspecialchars($row['type_name']); ?></td>
                                        <td class="p-3 text-green-700 font-bold"><?php echo $row['status'] == 'approved' ? '+'.$row['point_value'] : '0'; ?></td>
                                        <td class="p-3"><span class="px-3 py-1 rounded-full text-xs font-bold <?php echo $statusClass; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>