<?php
include 'header-admin.php';

// Connexion à la base de données
$mysqli = new mysqli("localhost", "root", "", "vehicules");
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// Fonction pour gérer l'upload d'image
function uploadImage($file, $target_dir = "Image/") {
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $target_file = $target_dir . basename($file["name"]);
    $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
    
    // Vérifier si c'est une vraie image
    $check = getimagesize($file["tmp_name"]);
    if($check === false) {
        return false;
    }
    
    // Vérifier la taille du fichier (max 5MB)
    if ($file["size"] > 5000000) {
        return false;
    }
    
    // Autoriser certains formats
    if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif" ) {
        return false;
    }
    
    // Générer un nom unique pour le fichier
    $new_filename = uniqid() . '.' . $imageFileType;
    $target_file = $target_dir . $new_filename;
    
    // Upload du fichier
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return $target_file;
    }
    return false;
}

// Traitement des actions CRUD
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $marque = $_POST['marque'];
                $modele = $_POST['modele'];
                $description = $_POST['description'];
                $prix = $_POST['prix'];
                $type = $_POST['type'];
                $puissance = $_POST['puissance'];
                $vitesse_max = $_POST['vitesse_max'];
                $acceleration = $_POST['acceleration'];
                $nitro = $_POST['nitro'];
                
                // Gérer l'upload de l'image
                $image_url = '';
                if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $image_url = uploadImage($_FILES['image']);
                }

                $query = "INSERT INTO voitures (marque, modele, description, prix, type, puissance, vitesse_max, acceleration, nitro, image_url) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param("sssdsiiiss", $marque, $modele, $description, $prix, $type, $puissance, $vitesse_max, $acceleration, $nitro, $image_url);
                $stmt->execute();
                $_SESSION['message'] = "Voiture ajoutée avec succès.";
                break;

            case 'edit':
                $id = $_POST['id'];
                $marque = $_POST['marque'];
                $modele = $_POST['modele'];
                $description = $_POST['description'];
                $prix = $_POST['prix'];
                $type = $_POST['type'];
                $puissance = $_POST['puissance'];
                $vitesse_max = $_POST['vitesse_max'];
                $acceleration = $_POST['acceleration'];
                $nitro = $_POST['nitro'];
                
                // Gérer l'upload de la nouvelle image si fournie
                $image_url = $_POST['current_image'];
                if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $new_image_url = uploadImage($_FILES['image']);
                    if($new_image_url) {
                        // Supprimer l'ancienne image si elle existe
                        if($image_url && file_exists($image_url)) {
                            unlink($image_url);
                        }
                        $image_url = $new_image_url;
                    }
                }

                $query = "UPDATE voitures SET marque=?, modele=?, description=?, prix=?, type=?, puissance=?, vitesse_max=?, acceleration=?, nitro=?, image_url=? WHERE id=?";
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param("sssdsiiissi", $marque, $modele, $description, $prix, $type, $puissance, $vitesse_max, $acceleration, $nitro, $image_url, $id);
                $stmt->execute();
                $_SESSION['message'] = "Voiture modifiée avec succès.";
                break;

            case 'delete':
                $id = $_POST['id'];
                // Récupérer l'URL de l'image avant la suppression
                $query = "SELECT image_url FROM voitures WHERE id=?";
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                
                // Supprimer l'image du serveur
                if($row['image_url'] && file_exists($row['image_url'])) {
                    unlink($row['image_url']);
                }
                
                // Supprimer l'enregistrement de la base de données
                $query = "DELETE FROM voitures WHERE id=?";
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $_SESSION['message'] = "Voiture supprimée avec succès.";
                break;
        }
        // Rediriger après l'action pour éviter la soumission multiple
        echo "<script>window.location.href = 'admin-voiture.php';</script>";
        exit();
    }
}

// Afficher le message s'il existe
if (isset($_SESSION['message'])) {
    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
            ' . $_SESSION['message'] . '
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
          </div>';
    unset($_SESSION['message']);
}

// Récupération des voitures
$query = "SELECT * FROM voitures ORDER BY marque, modele";
$result = $mysqli->query($query);
?>

<!-- Ajout des scripts Bootstrap et jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.min.js"></script>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Gestion des Voitures</h2>
        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addVoitureModal">
            <i class="fas fa-plus"></i> Ajouter une voiture
        </button>
    </div>

    <!-- Table des voitures -->
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Image</th>
                    <th>Marque</th>
                    <th>Modèle</th>
                    <th>Prix</th>
                    <th>Type</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td>
                        <?php if($row['image_url']): ?>
                            <img src="<?php echo htmlspecialchars($row['image_url']); ?>" alt="Voiture" style="max-width: 100px;">
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($row['marque']); ?></td>
                    <td><?php echo htmlspecialchars($row['modele']); ?></td>
                    <td><?php echo number_format($row['prix'], 2); ?> €</td>
                    <td><?php echo htmlspecialchars($row['type']); ?></td>
                    <td>
                        <button class="btn btn-sm btn-info edit-btn" 
                                data-id="<?php echo $row['id']; ?>"
                                data-marque="<?php echo htmlspecialchars($row['marque']); ?>"
                                data-modele="<?php echo htmlspecialchars($row['modele']); ?>"
                                data-description="<?php echo htmlspecialchars($row['description']); ?>"
                                data-prix="<?php echo $row['prix']; ?>"
                                data-type="<?php echo htmlspecialchars($row['type']); ?>"
                                data-puissance="<?php echo $row['puissance']; ?>"
                                data-vitesse="<?php echo $row['vitesse_max']; ?>"
                                data-acceleration="<?php echo $row['acceleration']; ?>"
                                data-nitro="<?php echo $row['nitro']; ?>"
                                data-image="<?php echo htmlspecialchars($row['image_url']); ?>">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger delete-btn" data-id="<?php echo $row['id']; ?>">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Ajout -->
<div class="modal fade" id="addVoitureModal" tabindex="-1" role="dialog" aria-labelledby="addVoitureModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addVoitureModalLabel">Ajouter une voiture</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label>Marque</label>
                        <input type="text" class="form-control" name="marque" required>
                    </div>
                    <div class="form-group">
                        <label>Modèle</label>
                        <input type="text" class="form-control" name="modele" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Prix</label>
                        <input type="number" class="form-control" name="prix" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <input type="text" class="form-control" name="type" required>
                    </div>
                    <div class="form-group">
                        <label>Puissance (ch)</label>
                        <input type="number" class="form-control" name="puissance" required>
                    </div>
                    <div class="form-group">
                        <label>Vitesse max (km/h)</label>
                        <input type="number" class="form-control" name="vitesse_max" required>
                    </div>
                    <div class="form-group">
                        <label>Accélération (0-100 km/h)</label>
                        <input type="number" class="form-control" name="acceleration" step="0.1" required>
                    </div>
                    <div class="form-group">
                        <label>Nitro</label>
                        <input type="number" class="form-control" name="nitro" step="0.1" required>
                    </div>
                    <div class="form-group">
                        <label>Image</label>
                        <input type="file" class="form-control-file" name="image" accept="image/*" required>
                        <small class="form-text text-muted">Formats acceptés : JPG, PNG, JPEG, GIF. Taille max : 5MB</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Ajouter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Modification -->
<div class="modal fade" id="editVoitureModal" tabindex="-1" role="dialog" aria-labelledby="editVoitureModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editVoitureModalLabel">Modifier une voiture</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <input type="hidden" name="current_image" id="edit_current_image">
                    <div class="form-group">
                        <label>Marque</label>
                        <input type="text" class="form-control" name="marque" id="edit_marque" required>
                    </div>
                    <div class="form-group">
                        <label>Modèle</label>
                        <input type="text" class="form-control" name="modele" id="edit_modele" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" id="edit_description" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Prix</label>
                        <input type="number" class="form-control" name="prix" id="edit_prix" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <input type="text" class="form-control" name="type" id="edit_type" required>
                    </div>
                    <div class="form-group">
                        <label>Puissance (ch)</label>
                        <input type="number" class="form-control" name="puissance" id="edit_puissance" required>
                    </div>
                    <div class="form-group">
                        <label>Vitesse max (km/h)</label>
                        <input type="number" class="form-control" name="vitesse_max" id="edit_vitesse" required>
                    </div>
                    <div class="form-group">
                        <label>Accélération (0-100 km/h)</label>
                        <input type="number" class="form-control" name="acceleration" id="edit_acceleration" step="0.1" required>
                    </div>
                    <div class="form-group">
                        <label>Nitro</label>
                        <input type="number" class="form-control" name="nitro" id="edit_nitro" step="0.1" required>
                    </div>
                    <div class="form-group">
                        <label>Image actuelle</label>
                        <div id="edit_current_image_preview"></div>
                    </div>
                    <div class="form-group">
                        <label>Nouvelle image (optionnel)</label>
                        <input type="file" class="form-control-file" name="image" accept="image/*">
                        <small class="form-text text-muted">Formats acceptés : JPG, PNG, JPEG, GIF. Taille max : 5MB</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Modifier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Suppression -->
<div class="modal fade" id="deleteVoitureModal" tabindex="-1" role="dialog" aria-labelledby="deleteVoitureModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteVoitureModalLabel">Confirmer la suppression</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir supprimer cette voiture ?</p>
            </div>
            <div class="modal-footer">
                <form method="POST">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_id">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">Supprimer</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Gestion du bouton d'édition
    $('.edit-btn').click(function() {
        var id = $(this).data('id');
        $('#edit_id').val(id);
        $('#edit_marque').val($(this).data('marque'));
        $('#edit_modele').val($(this).data('modele'));
        $('#edit_description').val($(this).data('description'));
        $('#edit_prix').val($(this).data('prix'));
        $('#edit_type').val($(this).data('type'));
        $('#edit_puissance').val($(this).data('puissance'));
        $('#edit_vitesse').val($(this).data('vitesse'));
        $('#edit_acceleration').val($(this).data('acceleration'));
        $('#edit_nitro').val($(this).data('nitro'));
        
        var imageUrl = $(this).data('image');
        $('#edit_current_image').val(imageUrl);
        if(imageUrl) {
            $('#edit_current_image_preview').html('<img src="' + imageUrl + '" alt="Voiture" style="max-width: 200px;">');
        } else {
            $('#edit_current_image_preview').html('<p>Aucune image</p>');
        }
        
        $('#editVoitureModal').modal('show');
    });

    // Gestion du bouton de suppression
    $('.delete-btn').click(function() {
        var id = $(this).data('id');
        $('#delete_id').val(id);
        $('#deleteVoitureModal').modal('show');
    });
});
</script>

</div>
</body>
</html> 