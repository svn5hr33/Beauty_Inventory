<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();
require_admin();

// Delete partner
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $conn->prepare("DELETE FROM brand_partners WHERE partner_id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Brand partner deleted successfully";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Cannot delete - partner has products linked to it";
    }
    header("Location: partners.php");
    exit();
}

// Edit partner
$edit_partner = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM brand_partners WHERE partner_id = ?");
    $stmt->execute([$id]);
    $edit_partner = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Update partner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $id = (int)$_POST['edit_id'];
    $name = clean_input($_POST['company_name'] ?? '');
    $type = clean_input($_POST['brand_type'] ?? 'drugstore');
    $contact = clean_input($_POST['representative'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    $city = clean_input($_POST['city'] ?? '');

    if (empty($name)) {
        $_SESSION['error'] = "Company name is required";
    } else {
        $stmt = $conn->prepare("UPDATE brand_partners SET company_name=?, brand_type=?, representative=?, email=?, phone=?, city=? WHERE partner_id=?");
        if ($stmt->execute([$name, $type, $contact, $email, $phone, $city, $id])) {
            $_SESSION['success'] = "Brand partner updated successfully";
            header("Location: partners.php");
            exit();
        } else {
            $_SESSION['error'] = "Error updating partner";
        }
    }
}

// Create partner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['edit_id'])) {
    $name = clean_input($_POST['company_name'] ?? '');
    $type = clean_input($_POST['brand_type'] ?? 'drugstore');
    $contact = clean_input($_POST['representative'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    $city = clean_input($_POST['city'] ?? '');

    if (empty($name)) {
        $_SESSION['error'] = "Company name is required";
    } else {
        $stmt = $conn->prepare("INSERT INTO brand_partners (company_name, brand_type, representative, email, phone, city) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $type, $contact, $email, $phone, $city])) {
            $_SESSION['success'] = "Brand partner added successfully";
            header("Location: partners.php");
            exit();
        } else {
            $_SESSION['error'] = "Error adding partner";
        }
    }
}

$page_title = "Brand Partners";
require_once '../includes/header.php';

$result = $conn->query("SELECT * FROM brand_partners ORDER BY company_name");
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">
            <i class="fas fa-handshake"></i>
            Brand Partners
        </h1>
        <p class="page-subtitle">Manage your beauty suppliers and vendors</p>
    </div>
    <div class="page-actions">
        <button onclick="document.getElementById('addModal').style.display='flex'" class="btn btn-primary">
            <i class="fas fa-plus"></i>
            Add Partner
        </button>
    </div>
</div>

<div class="card">
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Company</th>
                    <th>Type</th>
                    <th>Representative</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>City</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->rowCount() > 0): ?>
                    <?php while ($row = $result->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td><strong><?php echo clean_output($row['company_name']); ?></strong></td>
                            <td>
                                <span class="badge badge-rose"><?php echo ucfirst($row['brand_type']); ?></span>
                            </td>
                            <td><?php echo clean_output($row['representative'] ?: '-'); ?></td>
                            <td><?php echo clean_output($row['email'] ?: '-'); ?></td>
                            <td><?php echo clean_output($row['phone'] ?: '-'); ?></td>
                            <td><?php echo clean_output($row['city'] ?: '-'); ?></td>
                            <td>
                                <a href="partners.php?edit=<?php echo $row['partner_id']; ?>"
                                    class="btn btn-secondary btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="partners.php?delete=<?php echo $row['partner_id']; ?>"
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('Delete this partner?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 48px;">
                            <i class="fas fa-handshake" style="font-size: 32px; color: #ddd; margin-bottom: 12px; display: block;"></i>
                            <span class="text-muted">No brand partners yet</span>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Partner Modal -->
<div id="addModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); align-items: flex-start; justify-content: center; z-index: 2000; overflow-y: auto; padding: 20px;">
    <div style="background: #fff; border-radius: 12px; width: 100%; max-width: 500px; margin: 40px auto;">
        <div style="padding: 20px; border-bottom: 1px solid #fce7f3; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 18px;">Add Brand Partner</h3>
            <button onclick="document.getElementById('addModal').style.display='none'" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #888;">&times;</button>
        </div>
        <form method="POST" action="">
            <div style="padding: 20px;">
                <div class="form-group">
                    <label class="form-label">Company Name *</label>
                    <input type="text" name="company_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Brand Type</label>
                    <select name="brand_type" class="form-control">
                        <option value="drugstore">Drugstore</option>
                        <option value="luxury">Luxury</option>
                        <option value="korean">Korean Beauty</option>
                        <option value="indie">Indie</option>
                        <option value="organic">Organic</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Representative</label>
                    <input type="text" name="representative" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control">
                </div>
            </div>
            <div style="padding: 20px; border-top: 1px solid #fce7f3; display: flex; gap: 12px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('addModal').style.display='none'" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Partner</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Partner Modal -->
<?php if ($edit_partner): ?>
    <div id="editModal" style="display: flex; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); align-items: flex-start; justify-content: center; z-index: 2000; overflow-y: auto; padding: 20px;">
        <div style="background: #fff; border-radius: 12px; width: 100%; max-width: 500px; margin: 40px auto; max-height: none;">
            <div style="padding: 20px; border-bottom: 1px solid #fce7f3; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 18px;">Edit Brand Partner</h3>
                <a href="partners.php" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #888; text-decoration: none;">&times;</a>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="edit_id" value="<?php echo $edit_partner['partner_id']; ?>">
                <div style="padding: 20px;">
                    <div class="form-group">
                        <label class="form-label">Company Name *</label>
                        <input type="text" name="company_name" class="form-control" value="<?php echo clean_output($edit_partner['company_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Brand Type</label>
                        <select name="brand_type" class="form-control">
                            <option value="drugstore" <?php echo $edit_partner['brand_type'] === 'drugstore' ? 'selected' : ''; ?>>Drugstore</option>
                            <option value="luxury" <?php echo $edit_partner['brand_type'] === 'luxury' ? 'selected' : ''; ?>>Luxury</option>
                            <option value="korean" <?php echo $edit_partner['brand_type'] === 'korean' ? 'selected' : ''; ?>>Korean Beauty</option>
                            <option value="indie" <?php echo $edit_partner['brand_type'] === 'indie' ? 'selected' : ''; ?>>Indie</option>
                            <option value="organic" <?php echo $edit_partner['brand_type'] === 'organic' ? 'selected' : ''; ?>>Organic</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Representative</label>
                        <input type="text" name="representative" class="form-control" value="<?php echo clean_output($edit_partner['representative']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo clean_output($edit_partner['email']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?php echo clean_output($edit_partner['phone']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">City</label>
                        <input type="text" name="city" class="form-control" value="<?php echo clean_output($edit_partner['city']); ?>">
                    </div>
                </div>
                <div style="padding: 20px; border-top: 1px solid #fce7f3; display: flex; gap: 12px; justify-content: flex-end;">
                    <a href="partners.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>