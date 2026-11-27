<?php
// =============================================
// CONFIGURATION BASE DE DONNÉES
// =============================================
$host = '127.0.0.1';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
$db_name = 'BOUNOUARA_Farah_agency_system';

// Connexion initiale sans base de données spécifiée
try {
    $pdo = new PDO("mysql:host=$host;charset=$charset", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion MySQL : " . $e->getMessage());
}

// Vérifier si la base de données existe
$database_exists = false;
try {
    $pdo->exec("USE `$db_name`");
    $database_exists = true;
} catch (PDOException $e) {
    // La base de données n'existe pas encore
    $database_exists = false;
}

// Créer la base de données et les tables si elles n'existent pas
if (!$database_exists) {
    try {
        // Créer la base de données
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$db_name`");
        
        // Création des Tables avec multi-agences
        $tables_sql = [
            "CREATE TABLE IF NOT EXISTS agencies (
                agency_id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                address TEXT,
                city VARCHAR(100),
                phone VARCHAR(20),
                email VARCHAR(100),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                status ENUM('active','inactive') DEFAULT 'active'
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            
            "CREATE TABLE IF NOT EXISTS clients (
                client_id INT AUTO_INCREMENT PRIMARY KEY,
                agency_id INT NOT NULL,
                first_name VARCHAR(50), 
                last_name VARCHAR(50),
                email VARCHAR(100), 
                phone VARCHAR(20),
                driver_license VARCHAR(50), 
                address TEXT,
                registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (agency_id) REFERENCES agencies(agency_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            
            "CREATE TABLE IF NOT EXISTS cars (
                car_id INT AUTO_INCREMENT PRIMARY KEY,
                agency_id INT NOT NULL,
                brand VARCHAR(50), 
                model VARCHAR(50), 
                year INT,
                license_plate VARCHAR(20), 
                color VARCHAR(20),
                mileage INT, 
                status ENUM('available','rented','maintenance') DEFAULT 'available',
                daily_price DECIMAL(10,2),
                FOREIGN KEY (agency_id) REFERENCES agencies(agency_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            
            "CREATE TABLE IF NOT EXISTS staff (
                staff_id INT AUTO_INCREMENT PRIMARY KEY,
                agency_id INT,
                username VARCHAR(50), 
                password_hash VARCHAR(255),
                role ENUM('super_admin','admin','agent','mechanic'),
                first_name VARCHAR(50), 
                last_name VARCHAR(50),
                email VARCHAR(100), 
                phone VARCHAR(20),
                FOREIGN KEY (agency_id) REFERENCES agencies(agency_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            
            "CREATE TABLE IF NOT EXISTS rentals (
                rental_id INT AUTO_INCREMENT PRIMARY KEY,
                agency_id INT NOT NULL,
                client_id INT, 
                car_id INT, 
                staff_id INT,
                start_date DATE, 
                end_date DATE,
                total_price DECIMAL(10,2), 
                status ENUM('active','completed','cancelled') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                notes TEXT,
                FOREIGN KEY (agency_id) REFERENCES agencies(agency_id) ON DELETE CASCADE,
                FOREIGN KEY (client_id) REFERENCES clients(client_id) ON DELETE CASCADE,
                FOREIGN KEY (car_id) REFERENCES cars(car_id) ON DELETE CASCADE,
                FOREIGN KEY (staff_id) REFERENCES staff(staff_id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            
            "CREATE TABLE IF NOT EXISTS payments (
                payment_id INT AUTO_INCREMENT PRIMARY KEY,
                agency_id INT NOT NULL,
                rental_id INT, 
                amount DECIMAL(10,2),
                payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
                payment_type ENUM('caution','paiement','remboursement') DEFAULT 'paiement',
                payment_method ENUM('especes','carte','virement') DEFAULT 'especes',
                note TEXT,
                FOREIGN KEY (agency_id) REFERENCES agencies(agency_id) ON DELETE CASCADE,
                FOREIGN KEY (rental_id) REFERENCES rentals(rental_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            
            "CREATE TABLE IF NOT EXISTS maintenance (
                maintenance_id INT AUTO_INCREMENT PRIMARY KEY,
                agency_id INT NOT NULL,
                car_id INT, 
                description TEXT,
                start_date DATE, 
                end_date DATE,
                cost DECIMAL(10,2),
                status ENUM('in_progress','completed') DEFAULT 'in_progress',
                added_by_staff_id INT,
                mechanic_notes TEXT,
                FOREIGN KEY (agency_id) REFERENCES agencies(agency_id) ON DELETE CASCADE,
                FOREIGN KEY (car_id) REFERENCES cars(car_id) ON DELETE CASCADE,
                FOREIGN KEY (added_by_staff_id) REFERENCES staff(staff_id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            
            "CREATE TABLE IF NOT EXISTS reservation_requests (
                request_id INT AUTO_INCREMENT PRIMARY KEY,
                agency_id INT NOT NULL,
                client_name VARCHAR(100) NOT NULL,
                client_email VARCHAR(100) NOT NULL,
                client_phone VARCHAR(20) NOT NULL,
                car_id INT,
                car_brand VARCHAR(50),
                car_model VARCHAR(50),
                start_date DATE,
                end_date DATE,
                message TEXT,
                status ENUM('pending','confirmed','cancelled') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (agency_id) REFERENCES agencies(agency_id) ON DELETE CASCADE,
                FOREIGN KEY (car_id) REFERENCES cars(car_id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
        ];
        
        foreach ($tables_sql as $sql) {
            $pdo->exec($sql);
        }
        
        // Vérifier si les tables sont vides et insérer les données de démo
        $agencies_count = $pdo->query("SELECT COUNT(*) FROM agencies")->fetchColumn();
        
        if ($agencies_count == 0) {
            // Insertion Données de Démo
            $pdo->exec("INSERT INTO agencies (name, address, city, phone, email) VALUES 
                ('BF Car Rent Paris', '123 Avenue des Champs-Élysées', 'Paris', '01 23 45 67 89', 'paris@bfcarrent.com'),
                ('BF Car Rent Lyon', '45 Avenue des Champs', 'Lyon', '04 56 78 90 12', 'lyon@bfcarrent.com'),
                ('BF Car Rent Marseille', '78 Rue du Commerce', 'Marseille', '04 91 23 45 67', 'marseille@bfcarrent.com'),
                ('BF Car Rent Bordeaux', '89 Avenue Victor Hugo', 'Bordeaux', '05 56 78 90 12', 'bordeaux@bfcarrent.com'),
                ('Auto Premium Toulouse', '34 Rue de Rome', 'Toulouse', '05 61 23 45 67', 'contact@autopremium.com')");
            
            // Super Admin (sans agence spécifique, peut gérer toutes les agences)
            $pdo->exec("INSERT INTO staff (agency_id, first_name, last_name, email, phone, role, password_hash) VALUES 
                (NULL, 'BOUNOUARA', 'Farah', 'farah@system.com', '0600000000', 'super_admin', MD5('superadmin123'))");
            
            // Staff pour BF Car Rent Paris
            $pdo->exec("INSERT INTO staff (agency_id, first_name, last_name, email, phone, role, password_hash) VALUES 
                (1, 'Marie', 'Dupont', 'marie.dupont@bfcarrent.com', '0601020304', 'admin', MD5('admin123')),
                (1, 'Lucas', 'Girard', 'lucas.girard@bfcarrent.com', '0605060708', 'agent', MD5('agent123')),
                (1, 'Emma', 'Petit', 'emma.petit@bfcarrent.com', '0609101112', 'mechanic', MD5('mech123'))");
            
            // Staff pour BF Car Rent Lyon
            $pdo->exec("INSERT INTO staff (agency_id, first_name, last_name, email, phone, role, password_hash) VALUES 
                (2, 'Sophie', 'Leroy', 'sophie.leroy@bfcarrent.com', '0613141516', 'admin', MD5('admin456')),
                (2, 'Thomas', 'Moreau', 'thomas.moreau@bfcarrent.com', '0617181920', 'agent', MD5('agent456'))");
            
            // Staff pour BF Car Rent Marseille
            $pdo->exec("INSERT INTO staff (agency_id, first_name, last_name, email, phone, role, password_hash) VALUES 
                (3, 'Jean', 'Martin', 'jean.martin@bfcarrent.com', '0621222324', 'admin', MD5('admin789')),
                (3, 'Camille', 'Roux', 'camille.roux@bfcarrent.com', '0625262728', 'agent', MD5('agent789'))");
            
            // Staff pour BF Car Rent Bordeaux
            $pdo->exec("INSERT INTO staff (agency_id, first_name, last_name, email, phone, role, password_hash) VALUES 
                (4, 'Antoine', 'Lefevre', 'antoine.lefevre@bfcarrent.com', '0630313233', 'admin', MD5('admin101')),
                (4, 'Chloe', 'Michel', 'chloe.michel@bfcarrent.com', '0634353637', 'agent', MD5('agent101'))");
            
            // Staff pour Auto Premium Toulouse
            $pdo->exec("INSERT INTO staff (agency_id, first_name, last_name, email, phone, role, password_hash) VALUES 
                (5, 'Nicolas', 'Fournier', 'nicolas.fournier@autopremium.com', '0638394041', 'admin', MD5('admin202')),
                (5, 'Julie', 'Girard', 'julie.girard@autopremium.com', '0642434445', 'agent', MD5('agent202'))");
            
            // Clients pour différentes agences - CORRIGÉ (virgule au lieu de point-virgule)
            $pdo->exec("INSERT INTO clients (agency_id, first_name, last_name, email, phone, driver_license, address) VALUES 
                (1, 'Paul', 'Dubois', 'paul.dubois@email.com', '0612345678', 'LIC123456', '12 Rue de Paris, Paris'),
                (1, 'Julie', 'Martin', 'julie.martin@email.com', '0623456789', 'LIC234567', '34 Avenue Victor Hugo, Paris'),
                (1, 'Alexandre', 'Garnier', 'alexandre.garnier@email.com', '0614567890', 'LIC113344', '49 Rue du Commerce, Paris'),
                (1, 'Clara', 'Chevalier', 'clara.chevalier@email.com', '0625678901', 'LIC224455', '71 Avenue des Gobelins, Paris'),
                (1, 'Sarah', 'Martinez', 'sarah.martinez@email.com', '0602345678', 'LIC001122', '37 Rue de Vaugirard, Paris'),
                (2, 'Marc', 'Bernard', 'marc.bernard@email.com', '0634567890', 'LIC345678', '56 Rue de Lyon, Lyon'),
                (2, 'Maxime', 'Lopez', 'maxime.lopez@email.com', '0691234567', 'LIC990011', '25 Rue de la Boétie, Paris'),
                (3, 'Sophie', 'Petit', 'sophie.petit@email.com', '0645678901', 'LIC456789', '78 Boulevard Marseille, Marseille'),
                (4, 'Thomas', 'Robert', 'thomas.robert@email.com', '0656789012', 'LIC567890', '90 Rue Bordeaux, Bordeaux'),
                (5, 'Laura', 'Richard', 'laura.richard@email.com', '0667890123', 'LIC678901', '23 Avenue Toulouse, Toulouse')");
            
            // Voitures pour différentes agences - CORRIGÉ (pas de voitures en double)
            $pdo->exec("INSERT INTO cars (agency_id, brand, model, year, license_plate, color, mileage, status, daily_price) VALUES 
                (1, 'Peugeot', '208', 2022, 'AB-123-CD', 'Bleu', 15000, 'available', 45.00),
                (1, 'Renault', 'Clio', 2021, 'EF-456-GH', 'Rouge', 22000, 'available', 40.00),
                (1, 'Citroën', 'C3', 2023, 'IJ-789-KL', 'Blanc', 8000, 'rented', 42.00),
                (1, 'Peugeot', '3008', 2023, 'AA-111-BB', 'Gris', 5000, 'available', 65.00),
                (1, 'Renault', 'Captur', 2022, 'BB-222-CC', 'Blanc', 12000, 'available', 55.00),
                (1, 'Citroën', 'C4', 2023, 'CC-333-DD', 'Bleu', 8000, 'available', 48.00),
                (2, 'Volkswagen', 'Golf', 2022, 'MN-012-OP', 'Noir', 18000, 'available', 50.00),
                (2, 'BMW', 'Serie 3', 2023, 'QR-345-ST', 'Gris', 12000, 'available', 85.00),
                (2, 'Volkswagen', 'Polo', 2023, 'DD-444-EE', 'Bleu', 3000, 'available', 42.00),
                (2, 'BMW', 'X1', 2023, 'EE-555-FF', 'Blanc', 5000, 'available', 95.00),
                (3, 'Mercedes', 'Classe A', 2022, 'UV-678-WX', 'Argent', 25000, 'maintenance', 90.00),
                (3, 'Audi', 'A3', 2021, 'YZ-901-AB', 'Bleu marine', 30000, 'available', 75.00),
                (3, 'Mercedes', 'Classe C', 2023, 'FF-666-GG', 'Noir', 7000, 'available', 120.00),
                (3, 'Audi', 'Q3', 2023, 'GG-777-HH', 'Gris', 6000, 'available', 85.00),
                (4, 'Toyota', 'Yaris', 2023, 'CD-234-EF', 'Vert', 10000, 'available', 38.00),
                (4, 'Ford', 'Focus', 2022, 'GH-567-IJ', 'Orange', 28000, 'rented', 48.00),
                (4, 'Toyota', 'Corolla', 2023, 'HH-888-II', 'Bleu', 5000, 'available', 58.00),
                (4, 'Ford', 'Puma', 2023, 'II-999-JJ', 'Vert', 4000, 'available', 52.00),
                (5, 'Tesla', 'Model 3', 2023, 'KL-890-MN', 'Blanc nacré', 5000, 'available', 120.00),
                (5, 'Hyundai', 'Tucson', 2022, 'OP-123-QR', 'Gris métallisé', 20000, 'available', 65.00),
                (5, 'Tesla', 'Model Y', 2023, 'JJ-000-KK', 'Blanc', 5000, 'available', 135.00),
                (5, 'Hyundai', 'Kona', 2023, 'KK-111-LL', 'Bleu', 4000, 'available', 58.00)");
            
            // Locations de démonstration - CORRIGÉ (IDs cohérents)
            $pdo->exec("INSERT INTO rentals (agency_id, client_id, car_id, staff_id, start_date, end_date, total_price, status) VALUES 
                (1, 1, 3, 3, '2024-01-15', '2024-01-20', 210.00, 'completed'),
                (1, 2, 1, 3, '2024-02-01', '2024-02-05', 225.00, 'completed'),
                (1, 3, 2, 3, '2024-02-10', '2024-02-12', 80.00, 'completed'),
                (1, 4, 4, 3, '2024-02-15', '2024-02-20', 325.00, 'active'),
                (1, 5, 5, 3, '2024-02-25', '2024-03-01', 275.00, 'completed'),
                (2, 6, 7, 6, '2024-02-01', '2024-02-05', 250.00, 'completed'),
                (2, 7, 8, 6, '2024-02-10', '2024-02-15', 425.00, 'completed'),
                (3, 8, 11, 7, '2024-01-25', '2024-01-30', 450.00, 'completed'),
                (3, 8, 12, 8, '2024-03-01', '2024-03-05', 375.00, 'active'),
                (4, 9, 15, 9, '2024-02-10', '2024-02-15', 190.00, 'completed'),
                (4, 9, 16, 10, '2024-03-10', '2024-03-15', 240.00, 'active'),
                (5, 10, 19, 12, '2024-02-01', '2024-02-05', 600.00, 'completed'),
                (5, 10, 20, 11, '2024-03-05', '2024-03-10', 325.00, 'active')");
            
            // Paiements de démonstration
            $pdo->exec("INSERT INTO payments (agency_id, rental_id, amount, payment_type, payment_method, note) VALUES 
                (1, 1, 210.00, 'paiement', 'carte', 'Paiement complet'),
                (1, 1, 500.00, 'caution', 'especes', 'Caution rendue le 20/01'),
                (2, 6, 340.00, 'paiement', 'virement', 'Virement reçu'),
                (4, 10, 120.00, 'paiement', 'carte', 'Acompte 50%')");
            
            // Maintenances de démonstration
            $pdo->exec("INSERT INTO maintenance (agency_id, car_id, description, start_date, end_date, cost, status, added_by_staff_id) VALUES 
                (3, 11, 'Changement des plaquettes de frein', '2024-01-10', '2024-01-12', 280.50, 'completed', 7),
                (1, 1, 'Vidange et révision générale', '2024-02-05', NULL, 150.00, 'in_progress', 3)");
            
            // Définir un flag pour indiquer que la base a été initialisée
            $_SESSION['db_initialized'] = true;
        }
        
    } catch (PDOException $e) {
        // Si une erreur survient pendant la création, afficher un message d'erreur
        die("Erreur lors de l'initialisation de la base de données : " . $e->getMessage());
    }
}
// =============================================
// LOGIQUE PHP - GESTION DES SESSIONS ET CONNEXION
// =============================================
session_start();
$loggedIn = false; 
$staff = null; 
$role = ''; 
$agency_id = 0; 
$is_super_admin = false;
$selected_agency_id = 0;

// Logout
if (isset($_GET['logout'])) { 
    session_destroy(); 
    header("Location: " . basename($_SERVER['PHP_SELF'])); 
    exit; 
}

// Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $stmt = $pdo->prepare("SELECT s.*, a.name as agency_name, a.agency_id as agency_id_val FROM staff s LEFT JOIN agencies a ON s.agency_id = a.agency_id WHERE s.email = ?");
    $stmt->execute([$_POST['email']]);
    $user = $stmt->fetch();
    if ($user && md5($_POST['password']) === $user['password_hash']) {
        $_SESSION['staff_id'] = $user['staff_id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['agency_id'] = $user['agency_id_val'];
        $_SESSION['agency_name'] = $user['agency_name'] ?? 'Système Multi-Agences';
        $_SESSION['staff_agency_id'] = $user['agency_id']; // L'agence d'affectation du staff
        
        // Pour le super admin, initialiser l'agence sélectionnée à la première agence active
        if ($user['role'] == 'super_admin') {
            $first_agency = $pdo->query("SELECT agency_id, name FROM agencies WHERE status = 'active' LIMIT 1")->fetch();
            $_SESSION['selected_agency_id'] = $first_agency['agency_id'] ?? 0;
            $_SESSION['selected_agency_name'] = $first_agency['name'] ?? 'Toutes les agences';
        } else {
            $_SESSION['selected_agency_id'] = $user['agency_id_val'];
            $_SESSION['selected_agency_name'] = $user['agency_name'];
        }
        
        header("Location: " . basename($_SERVER['PHP_SELF'])); 
        exit;
    } else { 
        $login_error = "Identifiants incorrects"; 
    }
}

// Session Check
if (isset($_SESSION['staff_id'])) {
    $stmt = $pdo->prepare("SELECT s.*, a.name as agency_name, a.agency_id as agency_id_val FROM staff s LEFT JOIN agencies a ON s.agency_id = a.agency_id WHERE s.staff_id = ?");
    $stmt->execute([$_SESSION['staff_id']]);
    $staff = $stmt->fetch();
    $loggedIn = true;
    $role = $_SESSION['role'];
    $agency_id = $_SESSION['agency_id'];
    $agency_name = $_SESSION['agency_name'];
    $is_super_admin = ($role == 'super_admin');
    $selected_agency_id = $_SESSION['selected_agency_id'] ?? $agency_id;
    $selected_agency_name = $_SESSION['selected_agency_name'] ?? $agency_name;
    
    // Gestion du changement d'agence pour le super admin
    if ($is_super_admin && isset($_GET['change_agency'])) {
        $new_agency_id = intval($_GET['change_agency']);
        if ($new_agency_id == 0) {
            // Mode "Toutes les agences"
            $_SESSION['selected_agency_id'] = 0;
            $_SESSION['selected_agency_name'] = 'Toutes les agences';
        } else {
            $stmt = $pdo->prepare("SELECT name FROM agencies WHERE agency_id = ?");
            $stmt->execute([$new_agency_id]);
            $agency = $stmt->fetch();
            if ($agency) {
                $_SESSION['selected_agency_id'] = $new_agency_id;
                $_SESSION['selected_agency_name'] = $agency['name'];
            }
        }
        $selected_agency_id = $_SESSION['selected_agency_id'];
        $selected_agency_name = $_SESSION['selected_agency_name'];
    }
}

// CORRECTION DU PROBLÈME : Définir $current_agency_id pour une utilisation cohérente
$current_agency_id = $selected_agency_id;
if (!$is_super_admin) {
    $current_agency_id = $agency_id;
}

// Init Variables
$edit_client = null; 
$edit_car = null; 
$edit_staff = null; 
$edit_rental = null; 
$edit_agency = null;
$edit_maintenance = null;
$show_rental_form = isset($_GET['new_rental']);
$section = $_GET['section'] ?? 'dashboard';

// Déterminer les sections autorisées (MÉCANICIEN: dashboard et maintenance seulement)
if ($is_super_admin) {
    $allowed = ['dashboard','agencies','clients','staff','cars'];
} else {
    $allowed = match($role) {
        'admin' => ['dashboard','clients','staff','cars','rentals','payments','maintenance'],
        'agent' => ['dashboard','clients','cars','rentals','payments','maintenance'], 
        'mechanic' => ['dashboard','maintenance'], // MÉCANICIEN: seulement dashboard et maintenance
        default => []
    };
}

if (!in_array($section, $allowed)) $section = 'dashboard';

// =============================================
// TRAITEMENT DES FORMULAIRES (CRUD)
// =============================================
$message = '';

// Gestion des agences (super admin seulement)
if ($section === 'agencies' && $is_super_admin) {
    if (isset($_GET['delete_agency'])) {
        $pdo->prepare("DELETE FROM agencies WHERE agency_id = ?")->execute([$_GET['delete_agency']]);
        $message = "<div class='message success'>Agence supprimée.</div>";
    }
    if (isset($_GET['edit_agency'])) {
        $stmt = $pdo->prepare("SELECT * FROM agencies WHERE agency_id = ?");
        $stmt->execute([$_GET['edit_agency']]);
        $edit_agency = $stmt->fetch();
    }
    if (isset($_POST['save_agency'])) {
        if (!empty($_POST['agency_id'])) {
            $stmt = $pdo->prepare("UPDATE agencies SET name=?, address=?, city=?, phone=?, email=?, status=? WHERE agency_id=?");
            $stmt->execute([$_POST['name'], $_POST['address'], $_POST['city'], $_POST['phone'], $_POST['email'], $_POST['status'], $_POST['agency_id']]);
            $message = "<div class='message success'>Agence modifiée avec succès.</div>";
            $edit_agency = null;
        } else {
            $stmt = $pdo->prepare("INSERT INTO agencies (name, address, city, phone, email, status) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$_POST['name'], $_POST['address'], $_POST['city'], $_POST['phone'], $_POST['email'], $_POST['status']]);
            $message = "<div class='message success'>Agence ajoutée avec succès.</div>";
        }
    }
}

// Clients (gestion différente pour super admin)
if ($section === 'clients') {
    // Pour super admin: mode consultation uniquement, pas de modifications
    if (!$is_super_admin) {
        // CORRECTION DU PROBLÈME : Utiliser $current_agency_id au lieu de $agency_id
        if (isset($_GET['delete_client'])) {
            $pdo->prepare("DELETE FROM clients WHERE client_id = ? AND agency_id = ?")->execute([$_GET['delete_client'], $current_agency_id]);
            $message = "<div class='message success'>Client supprimé.</div>";
        }
        if (isset($_GET['edit_client'])) {
            $stmt = $pdo->prepare("SELECT * FROM clients WHERE client_id = ? AND agency_id = ?");
            $stmt->execute([$_GET['edit_client'], $current_agency_id]);
            $edit_client = $stmt->fetch();
        }
        if (isset($_POST['save_client'])) {
            if (!empty($_POST['client_id'])) {
                $stmt = $pdo->prepare("UPDATE clients SET first_name=?, last_name=?, email=?, phone=?, driver_license=?, address=? WHERE client_id=? AND agency_id=?");
                $stmt->execute([$_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'], $_POST['driver_license'], $_POST['address'], $_POST['client_id'], $current_agency_id]);
                $message = "<div class='message success'>Client modifié avec succès.</div>";
                $edit_client = null;
            } else {
                // CORRECTION DU PROBLÈME PRINCIPAL : Utiliser $current_agency_id au lieu de $agency_id
                $stmt = $pdo->prepare("INSERT INTO clients (agency_id, first_name, last_name, email, phone, driver_license, address) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$current_agency_id, $_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'], $_POST['driver_license'], $_POST['address']]);
                $message = "<div class='message success'>Client ajouté avec succès.</div>";
            }
        }
    }
}

// Cars (gestion différente pour super admin et mécaniciens)
if ($section === 'cars') {
    // Pour super admin: mode consultation uniquement, pas de modifications
    if (!$is_super_admin && $role !== 'mechanic') {
        // Pour les autres rôles (sauf mécaniciens): gérer seulement les voitures de leur agence
        if (isset($_GET['delete_car'])) {
            $pdo->prepare("DELETE FROM cars WHERE car_id = ? AND agency_id = ?")->execute([$_GET['delete_car'], $current_agency_id]);
            $message = "<div class='message success'>Voiture supprimée.</div>";
        }
        if (isset($_GET['edit_car'])) {
            $stmt = $pdo->prepare("SELECT * FROM cars WHERE car_id = ? AND agency_id = ?");
            $stmt->execute([$_GET['edit_car'], $current_agency_id]);
            $edit_car = $stmt->fetch();
        }
        if (isset($_POST['save_car'])) {
            if (!empty($_POST['car_id'])) {
                $stmt = $pdo->prepare("UPDATE cars SET brand=?, model=?, year=?, license_plate=?, color=?, mileage=?, status=?, daily_price=? WHERE car_id=? AND agency_id=?");
                $stmt->execute([$_POST['brand'], $_POST['model'], $_POST['year'], $_POST['license_plate'], $_POST['color'], $_POST['mileage'], $_POST['status'], $_POST['daily_price'], $_POST['car_id'], $current_agency_id]);
                $message = "<div class='message success'>Voiture modifiée avec succès.</div>";
                $edit_car = null;
            } else {
                $stmt = $pdo->prepare("INSERT INTO cars (agency_id, brand, model, year, license_plate, color, mileage, status, daily_price) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$current_agency_id, $_POST['brand'], $_POST['model'], $_POST['year'], $_POST['license_plate'], $_POST['color'], $_POST['mileage'], $_POST['status'], $_POST['daily_price']]);
                $message = "<div class='message success'>Voiture ajoutée avec succès.</div>";
            }
        }
    }
}

// Staff (gestion différente pour super admin)
if ($section === 'staff') {
    if ($is_super_admin) {
        // Super admin peut ajouter/modifier des staff pour toutes les agences
        if (isset($_GET['delete_staff'])) {
            $pdo->prepare("DELETE FROM staff WHERE staff_id = ?")->execute([$_GET['delete_staff']]);
            $message = "<div class='message success'>Membre supprimé.</div>";
        }
        if (isset($_GET['edit_staff'])) {
            $stmt = $pdo->prepare("SELECT * FROM staff WHERE staff_id = ?");
            $stmt->execute([$_GET['edit_staff']]);
            $edit_staff = $stmt->fetch();
        }
        if (isset($_POST['save_staff'])) {
            $staff_agency_id = $_POST['agency_id'] == 'NULL' ? NULL : $_POST['agency_id'];
            
            if (!empty($_POST['staff_id'])) {
                $pass = !empty($_POST['password']) ? md5($_POST['password']) : $_POST['old_password_hash'];
                $stmt = $pdo->prepare("UPDATE staff SET agency_id=?, first_name=?, last_name=?, email=?, phone=?, role=?, password_hash=? WHERE staff_id=?");
                $stmt->execute([$staff_agency_id, $_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'], $_POST['role'], $pass, $_POST['staff_id']]);
                $message = "<div class='message success'>Membre modifié avec succès.</div>";
                $edit_staff = null;
            } else {
                $stmt = $pdo->prepare("INSERT INTO staff (agency_id, first_name, last_name, email, phone, role, password_hash) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$staff_agency_id, $_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'], $_POST['role'], md5($_POST['password'])]);
                $message = "<div class='message success'>Membre ajouté avec succès.</div>";
            }
        }
    } else {
        // Pour les autres rôles: gérer seulement le staff de leur agence
        if (isset($_GET['delete_staff']) && $_GET['delete_staff'] != $_SESSION['staff_id'] && ($role === 'admin')) {
            $pdo->prepare("DELETE FROM staff WHERE staff_id = ? AND agency_id = ?")->execute([$_GET['delete_staff'], $current_agency_id]);
            $message = "<div class='message success'>Membre supprimé.</div>";
        }
        if (isset($_GET['edit_staff']) && ($role === 'admin' || $_GET['edit_staff'] == $_SESSION['staff_id'])) {
            $stmt = $pdo->prepare("SELECT * FROM staff WHERE staff_id = ? AND agency_id = ?");
            $stmt->execute([$_GET['edit_staff'], $current_agency_id]);
            $edit_staff = $stmt->fetch();
        }
        if (isset($_POST['save_staff']) && ($role === 'admin' || $_POST['staff_id'] == $_SESSION['staff_id'])) {
            if (!empty($_POST['staff_id'])) {
                $pass = !empty($_POST['password']) ? md5($_POST['password']) : $_POST['old_password_hash'];
                $stmt = $pdo->prepare("UPDATE staff SET first_name=?, last_name=?, email=?, phone=?, role=?, password_hash=? WHERE staff_id=? AND agency_id=?");
                $stmt->execute([$_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'], $_POST['role'], $pass, $_POST['staff_id'], $current_agency_id]);
                $message = "<div class='message success'>Membre modifié avec succès.</div>";
                $edit_staff = null;
            } else if ($role === 'admin') {
                $stmt = $pdo->prepare("INSERT INTO staff (agency_id, first_name, last_name, email, phone, role, password_hash) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$current_agency_id, $_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'], $_POST['role'], md5($_POST['password'])]);
                $message = "<div class='message success'>Membre ajouté avec succès.</div>";
            }
        }
    }
}

// Rentals (super admin ne peut pas gérer les locations)
if ($section === 'rentals' && !$is_super_admin) {
    // Pour les autres rôles: gérer seulement les locations de leur agence
    if (isset($_GET['delete_rental'])) {
        $stmt = $pdo->prepare("SELECT car_id FROM rentals WHERE rental_id = ? AND agency_id = ?");
        $stmt->execute([$_GET['delete_rental'], $current_agency_id]);
        $rental = $stmt->fetch();
        
        $pdo->prepare("DELETE FROM rentals WHERE rental_id = ? AND agency_id = ?")->execute([$_GET['delete_rental'], $current_agency_id]);
        
        $check = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE car_id = ? AND status = 'active' AND agency_id = ?");
        $check->execute([$rental['car_id'], $current_agency_id]);
        if ($check->fetchColumn() == 0) {
            $pdo->prepare("UPDATE cars SET status = 'available' WHERE car_id = ? AND agency_id = ?")->execute([$rental['car_id'], $current_agency_id]);
        }
        
        $message = "<div class='message success'>Location supprimée.</div>";
    }
    if (isset($_GET['edit_rental'])) {
        $stmt = $pdo->prepare("SELECT * FROM rentals WHERE rental_id = ? AND agency_id = ?");
        $stmt->execute([$_GET['edit_rental'], $current_agency_id]);
        $edit_rental = $stmt->fetch();
        $show_rental_form = true;
    }
    if (isset($_POST['save_rental'])) {
        $start = $_POST['start_date'];
        $end = $_POST['end_date'];
        
        $start_time = strtotime($start);
        $end_time = strtotime($end);
        $days = ($end_time - $start_time) / (60 * 60 * 24) + 1;
        
        $car = $pdo->prepare("SELECT daily_price FROM cars WHERE car_id = ? AND agency_id = ?");
        $car->execute([$_POST['car_id'], $current_agency_id]);
        $car_data = $car->fetch();
        $total = $days * $car_data['daily_price'];
        
        $staff_id = $_SESSION['staff_id'];

        if (!empty($_POST['rental_id'])) {
            $pdo->prepare("UPDATE rentals SET client_id=?, car_id=?, start_date=?, end_date=?, total_price=?, status=?, notes=? WHERE rental_id=? AND agency_id=?")
                ->execute([$_POST['client_id'], $_POST['car_id'], $start, $end, $total, $_POST['status'], $_POST['notes'], $_POST['rental_id'], $current_agency_id]);
            $message = "<div class='message success'>Location modifiée avec succès.</div>";
            $edit_rental = null;
            $show_rental_form = false;
        } else {
            try {
                $pdo->beginTransaction();
                
                $pdo->prepare("INSERT INTO rentals (agency_id, client_id, car_id, staff_id, start_date, end_date, total_price, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$current_agency_id, $_POST['client_id'], $_POST['car_id'], $staff_id, $start, $end, $total, 'active', $_POST['notes']]);
                
                $pdo->prepare("UPDATE cars SET status='rented' WHERE car_id=? AND agency_id=?")->execute([$_POST['car_id'], $current_agency_id]);
                
                $pdo->commit();
                $message = "<div class='message success'>Location enregistrée avec succès.</div>";
                $show_rental_form = false;
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = "<div class='message error'>Erreur: " . $e->getMessage() . "</div>";
            }
        }
    }
    if (isset($_POST['complete_rental'])) {
        $rental_id = $_POST['rental_id'];
        $car_id = $_POST['car_id'];
        
        $pdo->prepare("UPDATE rentals SET status='completed' WHERE rental_id=? AND agency_id=?")->execute([$rental_id, $current_agency_id]);
        $pdo->prepare("UPDATE cars SET status='available' WHERE car_id=? AND agency_id=?")->execute([$car_id, $current_agency_id]);
        
        $message = "<div class='message success'>Location marquée comme terminée.</div>";
    }
}

// Payments (super admin ne peut pas gérer les paiements)
if ($section === 'payments' && !$is_super_admin) {
    // Pour les autres rôles: gérer seulement les paiements de leur agence
    if (isset($_GET['delete_payment'])) {
        $pdo->prepare("DELETE FROM payments WHERE payment_id = ? AND agency_id = ?")->execute([$_GET['delete_payment'], $current_agency_id]);
        $message = "<div class='message success'>Paiement supprimé.</div>";
    }
    if (isset($_POST['save_payment'])) {
        $pdo->prepare("INSERT INTO payments (agency_id, rental_id, amount, payment_type, payment_method, note) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$current_agency_id, $_POST['rental_id'], $_POST['amount'], $_POST['payment_type'], $_POST['payment_method'], $_POST['note']]);
        $message = "<div class='message success'>Paiement enregistré avec succès.</div>";
    }
}

// Maintenance (super admin ne peut pas gérer la maintenance)
if ($section === 'maintenance' && !$is_super_admin) {
    // Pour les autres rôles: gérer seulement la maintenance de leur agence
    if (isset($_POST['finish_maintenance'])) {
        $pdo->prepare("UPDATE cars SET status='available' WHERE car_id=? AND agency_id=?")->execute([$_POST['car_id'], $current_agency_id]);
        $pdo->prepare("UPDATE maintenance SET end_date=NOW(), cost=?, mechanic_notes=?, status='completed' WHERE maintenance_id=? AND agency_id=?")->execute([$_POST['cost'], $_POST['mechanic_notes'], $_POST['maintenance_id'], $current_agency_id]);
        $message = "<div class='message success'>Maintenance terminée.</div>";
    }
    if (isset($_POST['add_maintenance'])) {
        $pdo->prepare("UPDATE cars SET status='maintenance' WHERE car_id=? AND agency_id=?")->execute([$_POST['car_id'], $current_agency_id]);
        $pdo->prepare("INSERT INTO maintenance (agency_id, car_id, description, start_date, added_by_staff_id) VALUES (?, ?, ?, NOW(), ?)")->execute([$current_agency_id, $_POST['car_id'], $_POST['description'], $_SESSION['staff_id']]);
        $message = "<div class='message success'>Voiture envoyée en maintenance.</div>";
    }
    if (isset($_GET['edit_maintenance'])) {
        $stmt = $pdo->prepare("SELECT * FROM maintenance WHERE maintenance_id = ? AND agency_id = ?");
        $stmt->execute([$_GET['edit_maintenance'], $current_agency_id]);
        $edit_maintenance = $stmt->fetch();
    }
    if (isset($_POST['update_maintenance'])) {
        $stmt = $pdo->prepare("UPDATE maintenance SET description=?, cost=?, mechanic_notes=? WHERE maintenance_id=? AND agency_id=?");
        $stmt->execute([$_POST['description'], $_POST['cost'], $_POST['mechanic_notes'], $_POST['maintenance_id'], $current_agency_id]);
        $message = "<div class='message success'>Maintenance mise à jour.</div>";
        $edit_maintenance = null;
    }
}

// Traitement des demandes de réservation (page publique)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reservation_request'])) {
    $agency_id_req = $_POST['agency'];
    $client_name = $_POST['client_name'];
    $client_email = $_POST['client_email'];
    $client_phone = $_POST['client_phone'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $message_text = $_POST['message'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO reservation_requests (agency_id, client_name, client_email, client_phone, car_id, car_brand, car_model, start_date, end_date, message) VALUES (?, ?, ?, ?, NULL, NULL, NULL, ?, ?, ?)");
        $stmt->execute([$agency_id_req, $client_name, $client_email, $client_phone, $start_date, $end_date, $message_text]);
        
        $reservation_success = true;
        $reservation_message = "Votre demande de réservation a été envoyée avec succès ! Nous vous contacterons bientôt pour confirmation.";
    } catch (Exception $e) {
        $reservation_error = "Une erreur est survenue. Veuillez réessayer.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BF Car Rent System - Multi-Agence</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* ============================================= */
/* STYLES GÉNÉRAUX */
/* ============================================= */
:root {
    --primary: #dc2626;
    --primary-dark: #b91c1c;
    --secondary: #1e293b;
    --accent: #3b82f6;
    --success: #10b981;
    --warning: #f59e0b;
    --danger: #ef4444;
    --light: #f8fafc;
    --dark: #0f172a;
    --gray: #64748b;
    --border-radius: 8px;
    --shadow: 0 2px 4px rgba(0,0,0,0.1);
    --shadow-lg: 0 4px 8px rgba(0,0,0,0.15);
}

* { 
    margin:0; 
    padding:0; 
    box-sizing:border-box; 
    font-family: 'Roboto', sans-serif; 
}

body { 
    background: #f5f5f5; 
    color: #333; 
    min-height: 100vh;
}

/* ============================================= */
/* STYLES DES MESSAGES */
/* ============================================= */
.message {
    padding: 12px 16px;
    margin: 15px auto;
    border-radius: var(--border-radius);
    font-weight: 500;
    max-width: 800px;
    text-align: center;
    animation: fadeIn 0.5s ease;
    background: white;
    border: 1px solid #e5e7eb;
}
.message.success { 
    background: #d1fae5; 
    color: #065f46; 
    border-left: 4px solid var(--success); 
}
.message.error { 
    background: #fee2e2; 
    color: #991b1b; 
    border-left: 4px solid var(--danger); 
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* ============================================= */
/* STYLES PAGE D'ACCUEIL PUBLIQUE */
/* ============================================= */
.homepage {
    min-height: 100vh;
    background: #0f172a;
}

/* Header Public */
.public-header {
    background: white;
    padding: 15px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: fixed;
    width: 100%;
    top: 0;
    z-index: 1000;
    box-shadow: var(--shadow);
}

.logo {
    display: flex;
    align-items: center;
    gap: 10px;
}

.logo-icon {
    width: 40px;
    height: 40px;
    background: var(--primary);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 20px;
    font-weight: bold;
}

.logo-text h1 {
    font-size: 1.5rem;
    font-weight: 900;
    color: var(--dark);
}

.logo-text p {
    font-size: 0.8rem;
    color: var(--gray);
    margin-top: 2px;
}

.nav-public {
    display: flex;
    gap: 20px;
    align-items: center;
}

.nav-public a {
    color: var(--dark);
    text-decoration: none;
    font-weight: 500;
    font-size: 0.9rem;
    transition: color 0.3s;
    padding: 8px 0;
}

.nav-public a:hover {
    color: var(--primary);
}

.btn-login {
    background: var(--primary);
    color: white !important;
    padding: 8px 20px;
    border-radius: 4px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s;
}

.btn-login:hover {
    background: var(--primary-dark);
}

/* Hero Section */
.hero {
    padding: 150px 5% 80px;
    text-align: center;
    max-width: 1200px;
    margin: 0 auto;
}

.hero h2 {
    font-size: 2.5rem;
    font-weight: 900;
    color: white;
    margin-bottom: 20px;
}

.hero p {
    font-size: 1.1rem;
    color: rgba(255, 255, 255, 0.9);
    max-width: 700px;
    margin: 0 auto 40px;
}

.cta-buttons {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-bottom: 60px;
}

.btn-primary {
    background: var(--primary);
    color: white;
    padding: 12px 30px;
    border-radius: 4px;
    font-size: 1rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary:hover {
    background: var(--primary-dark);
}

.btn-secondary {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    padding: 12px 30px;
    border-radius: 4px;
    font-size: 1rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.btn-secondary:hover {
    background: rgba(255, 255, 255, 0.2);
}

/* Cars Section */
.cars-section {
    background: white;
    padding: 60px 5%;
    margin-top: -30px;
    position: relative;
}

.section-title {
    text-align: center;
    margin-bottom: 40px;
}

.section-title h3 {
    font-size: 2rem;
    font-weight: 900;
    color: var(--dark);
    margin-bottom: 15px;
}

.section-title p {
    color: var(--gray);
    font-size: 1rem;
    max-width: 600px;
    margin: 0 auto;
}

.cars-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
    max-width: 1200px;
    margin: 0 auto;
}

.car-card {
    background: white;
    border-radius: var(--border-radius);
    overflow: hidden;
    box-shadow: var(--shadow);
    transition: all 0.3s;
    border: 1px solid #e2e8f0;
    padding: 20px;
}

.car-card:hover {
    box-shadow: var(--shadow-lg);
}

.car-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 15px;
}

.car-title h4 {
    font-size: 1.2rem;
    font-weight: 700;
    color: #333;
    margin-bottom: 5px;
}

.car-meta {
    color: #666;
    font-size: 0.9rem;
    display: flex;
    gap: 10px;
    align-items: center;
}

.car-status {
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
}

.status-available {
    background: #d1fae5;
    color: #065f46;
}

.status-rented {
    background: #fee2e2;
    color: #991b1b;
}

.car-price {
    text-align: right;
}

.price-day {
    font-size: 1.5rem;
    font-weight: 900;
    color: var(--primary);
}

.price-unit {
    font-size: 0.8rem;
    color: #666;
    display: block;
}

.car-details {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #e2e8f0;
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #666;
    font-size: 0.9rem;
}

/* Info Section */
.info-section {
    background: var(--light);
    padding: 60px 5%;
    text-align: center;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    max-width: 1200px;
    margin: 0 auto;
}

.info-card {
    background: white;
    padding: 30px 20px;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    transition: all 0.3s;
}

.info-card:hover {
    box-shadow: var(--shadow-lg);
}

.info-icon {
    width: 50px;
    height: 50px;
    background: var(--primary);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    color: white;
    font-size: 20px;
}

.info-card h4 {
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 10px;
}

.info-card p {
    color: #666;
    line-height: 1.5;
    font-size: 0.9rem;
}

/* Contact Section */
.contact-section {
    background: var(--secondary);
    color: white;
    padding: 60px 5%;
    text-align: center;
}

.contact-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 40px;
    max-width: 1200px;
    margin: 0 auto;
    align-items: center;
}

.contact-info h3 {
    font-size: 1.8rem;
    font-weight: 900;
    margin-bottom: 20px;
}

.contact-info p {
    color: rgba(255, 255, 255, 0.8);
    margin-bottom: 30px;
    font-size: 1rem;
}

.contact-details {
    text-align: left;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
    color: rgba(255, 255, 255, 0.9);
}

.contact-item i {
    color: var(--primary);
    font-size: 1.1rem;
    width: 24px;
}

.contact-form {
    background: rgba(255, 255, 255, 0.05);
    padding: 30px;
    border-radius: var(--border-radius);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.form-group {
    margin-bottom: 15px;
}

.form-control {
    width: 100%;
    padding: 12px;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 4px;
    color: white;
    font-size: 1rem;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary);
}

.form-control::placeholder {
    color: rgba(255, 255, 255, 0.6);
}

textarea.form-control {
    min-height: 120px;
    resize: vertical;
}

.btn-submit {
    width: 100%;
    background: var(--primary);
    color: white;
    padding: 12px;
    border: none;
    border-radius: 4px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.btn-submit:hover {
    background: var(--primary-dark);
}

/* Footer */
.footer {
    background: var(--dark);
    color: white;
    padding: 40px 5% 20px;
}

.footer-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 30px;
    max-width: 1200px;
    margin: 0 auto 30px;
}

.footer-col h4 {
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 15px;
}

.footer-col p {
    color: rgba(255, 255, 255, 0.7);
    line-height: 1.5;
    margin-bottom: 15px;
    font-size: 0.9rem;
}

.footer-links {
    list-style: none;
}

.footer-links li {
    margin-bottom: 8px;
}

.footer-links a {
    color: rgba(255, 255, 255, 0.7);
    text-decoration: none;
    transition: color 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
}

.footer-links a:hover {
    color: var(--primary);
}

.social-links {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}

.social-links a {
    width: 36px;
    height: 36px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    text-decoration: none;
    transition: all 0.3s;
}

.social-links a:hover {
    background: var(--primary);
}

.copyright {
    text-align: center;
    padding-top: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    color: rgba(255, 255, 255, 0.5);
    font-size: 0.8rem;
}

/* ============================================= */
/* STYLES PAGE DE CONNEXION STAFF */
/* ============================================= */
.login-page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    padding: 20px;
}

.login-container {
    width: 100%;
    max-width: 1200px;
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-lg);
    overflow: hidden;
    display: flex;
    min-height: 700px;
}

.login-left {
    flex: 1;
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: white;
    padding: 50px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.login-left h1 {
    font-size: 2.5rem;
    font-weight: 900;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.login-left p {
    font-size: 1.1rem;
    margin-bottom: 40px;
    opacity: 0.9;
    line-height: 1.6;
}

.login-features {
    margin-top: 50px;
}

.feature {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.feature-icon {
    width: 50px;
    height: 50px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.feature-text h4 {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 5px;
}

.feature-text p {
    font-size: 0.9rem;
    opacity: 0.8;
    margin: 0;
}

.login-right {
    flex: 1;
    padding: 50px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.login-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 30px;
    border-bottom: 2px solid #e5e7eb;
    padding-bottom: 10px;
}

.tab-btn {
    padding: 12px 24px;
    background: none;
    border: none;
    font-size: 1rem;
    font-weight: 600;
    color: #6b7280;
    cursor: pointer;
    border-radius: 4px 4px 0 0;
    transition: all 0.3s;
    position: relative;
}

.tab-btn.active {
    color: var(--primary);
}

.tab-btn.active::after {
    content: '';
    position: absolute;
    bottom: -12px;
    left: 0;
    width: 100%;
    height: 3px;
    background: var(--primary);
    border-radius: 3px;
}

.agency-selection {
    margin-bottom: 30px;
}

.agency-card {
    background: white;
    border: 2px solid #e5e7eb;
    border-radius: var(--border-radius);
    padding: 20px;
    margin-bottom: 15px;
    cursor: pointer;
    transition: all 0.3s;
}

.agency-card:hover {
    border-color: var(--primary);
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.agency-card.selected {
    border-color: var(--primary);
    background: #fef2f2;
}

.agency-card h4 {
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 8px;
    color: #1f2937;
}

.agency-card p {
    color: #6b7280;
    font-size: 0.9rem;
    margin-bottom: 5px;
}

.agency-card .agency-phone {
    color: var(--primary);
    font-weight: 600;
}

.agency-staff {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #e5e7eb;
}

.staff-account {
    background: #f8fafc;
    padding: 10px;
    border-radius: 6px;
    margin-bottom: 8px;
}

.staff-account:last-child {
    margin-bottom: 0;
}

.staff-account strong {
    color: #1f2937;
    font-size: 0.9rem;
}

.staff-account span {
    color: #6b7280;
    font-size: 0.8rem;
    display: block;
    margin-top: 2px;
}

/* Formulaires de connexion */
.login-box {
    background: white;
    border-radius: var(--border-radius);
}

.login-header {
    text-align: center;
    margin-bottom: 30px;
}

.login-header .logo-icon {
    width: 60px;
    height: 60px;
    margin: 0 auto 15px;
}

.login-header h2 {
    font-size: 1.8rem;
    font-weight: 900;
    color: #333;
    margin-bottom: 10px;
}

.login-header p {
    color: #666;
}

.login-box .form-group label {
    color: #333;
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
}

.login-box .form-control {
    background: white;
    border: 1px solid #d1d5db;
    color: #333;
    padding: 12px;
    border-radius: 4px;
    width: 100%;
}

.login-box .form-control::placeholder {
    color: #9ca3af;
}

/* ============================================= */
/* STYLES INTERFACE ADMINISTRATION */
/* ============================================= */
.dashboard-container {
    min-height: 100vh;
    background: #f5f5f5;
}

/* Sidebar */
.sidebar {
    width: 250px;
    background: var(--dark);
    color: white;
    position: fixed;
    height: 100vh;
    overflow-y: auto;
    z-index: 100;
}

.sidebar-header {
    padding: 25px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    text-align: center;
}

.sidebar-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
}

.sidebar-logo-icon {
    width: 35px;
    height: 35px;
    background: var(--primary);
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    font-weight: bold;
    color: white;
}

.sidebar-logo-text h3 {
    font-size: 1.1rem;
    font-weight: 900;
    color: white;
}

.user-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
}

.user-info h4 {
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 3px;
}

.user-info p {
    font-size: 0.8rem;
    color: rgba(255, 255, 255, 0.7);
}

.sidebar-menu {
    padding: 15px 0;
}

.menu-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 20px;
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    transition: all 0.3s;
    border-left: 3px solid transparent;
}

.menu-item:hover {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    border-left-color: var(--primary);
}

.menu-item.active {
    background: rgba(220, 38, 38, 0.2);
    color: white;
    border-left-color: var(--primary);
}

.menu-item i {
    width: 20px;
    font-size: 16px;
}

/* Main Content */
.main-content {
    margin-left: 250px;
    padding: 15px;
    background: #f5f5f5;
}

.top-bar {
    background: white;
    border-radius: var(--border-radius);
    padding: 15px 20px;
    margin-bottom: 20px;
    box-shadow: var(--shadow);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.breadcrumb h1 {
    font-size: 1.5rem;
    font-weight: 900;
    color: #333;
    margin-bottom: 5px;
}

.breadcrumb p {
    color: #666;
    font-size: 0.9rem;
}

.top-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}

.btn-action {
    padding: 8px 16px;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 4px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
    font-size: 0.9rem;
}

.btn-action:hover {
    background: var(--primary-dark);
}

.btn-logout {
    background: var(--danger);
}

.btn-logout:hover {
    background: #dc2626;
}

/* Content Area */
.content-area {
    background: white;
    border-radius: var(--border-radius);
    padding: 20px;
    box-shadow: var(--shadow);
    margin-bottom: 20px;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #e2e8f0;
}

.section-header h2 {
    font-size: 1.3rem;
    font-weight: 700;
    color: #333;
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-add {
    background: var(--success);
    color: white;
    padding: 8px 16px;
    border: none;
    border-radius: 4px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.9rem;
}

.btn-add:hover {
    background: #0da271;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    text-align: center;
    border-top: 4px solid var(--primary);
    transition: all 0.3s;
}

.stat-card:hover {
    box-shadow: var(--shadow-lg);
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: var(--primary);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
    color: white;
    font-size: 20px;
}

.stat-value {
    font-size: 2rem;
    font-weight: 900;
    color: #333;
    margin-bottom: 5px;
}

.stat-label {
    color: #666;
    font-size: 0.9rem;
    font-weight: 500;
}

/* Tables */
.data-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    background: white;
}

.data-table th {
    background: #f8fafc;
    padding: 12px;
    text-align: left;
    font-weight: 600;
    color: #333;
    border-bottom: 2px solid #e2e8f0;
    font-size: 0.85rem;
}

.data-table td {
    padding: 12px;
    border-bottom: 1px solid #e2e8f0;
    color: #333;
    vertical-align: middle;
}

.data-table tr:hover td {
    background: #f8fafc;
}

.badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.badge-success {
    background: #d1fae5;
    color: #065f46;
}

.badge-warning {
    background: #fef3c7;
    color: #92400e;
}

.badge-danger {
    background: #fee2e2;
    color: #991b1b;
}

.badge-info {
    background: #dbeafe;
    color: #1e40af;
}

.btn-icon {
    width: 30px;
    height: 30px;
    border-radius: 4px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: white;
    text-decoration: none;
    margin: 0 2px;
    transition: all 0.3s;
    font-size: 0.9rem;
}

.btn-icon:hover {
    opacity: 0.9;
}

.btn-edit {
    background: var(--warning);
}

.btn-delete {
    background: var(--danger);
}

.btn-complete {
    background: var(--success);
}

/* Forms */
.form-panel {
    background: white;
    border-radius: var(--border-radius);
    padding: 20px;
    margin-bottom: 20px;
    border: 1px solid #e2e8f0;
}

.form-panel h3 {
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 20px;
    color: #333;
    display: flex;
    align-items: center;
    gap: 8px;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 600;
    color: #333;
    font-size: 0.9rem;
}

.form-control {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    font-size: 0.9rem;
    transition: all 0.3s;
    background: white;
    color: #333;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary);
}

select.form-control {
    cursor: pointer;
    background: white;
    color: #333;
}

.form-control::placeholder {
    color: #9ca3af;
}

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid #e2e8f0;
}

.btn-save {
    background: var(--success);
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 6px;
}

.btn-save:hover {
    background: #0da271;
}

.btn-cancel {
    background: var(--gray);
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
}

.btn-cancel:hover {
    background: #4b5563;
}

/* Rental Form Specific */
.rental-summary {
    background: #f0f9ff;
    border-radius: var(--border-radius);
    padding: 20px;
    margin-top: 15px;
    border: 1px solid #bae6fd;
}

.rental-summary h4 {
    color: #0369a1;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.summary-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 10px;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    padding: 6px 0;
    border-bottom: 1px solid #e2e8f0;
}

.summary-item:last-child {
    border-bottom: none;
    font-weight: 700;
    font-size: 1rem;
    color: var(--primary);
}

/* Cards générales */
.card {
    background: white;
    border-radius: var(--border-radius);
    padding: 15px;
    box-shadow: var(--shadow);
    border: 1px solid #e2e8f0;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #666;
    background: white;
}

.empty-state i {
    font-size: 2.5rem;
    margin-bottom: 15px;
    color: #cbd5e1;
}

.empty-state h4 {
    font-size: 1.1rem;
    margin-bottom: 10px;
    color: #333;
}

.empty-state p {
    margin-bottom: 20px;
    max-width: 400px;
    margin-left: auto;
    margin-right: auto;
    color: #666;
    font-size: 0.9rem;
}

/* Selecteur d'agence pour Super Admin */
.agency-selector {
    background: white;
    border-radius: var(--border-radius);
    padding: 15px;
    margin-bottom: 20px;
    box-shadow: var(--shadow);
    border: 1px solid #e2e8f0;
}

.agency-selector h4 {
    font-size: 1rem;
    margin-bottom: 10px;
    color: #333;
    display: flex;
    align-items: center;
    gap: 8px;
}

.agency-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.agency-btn {
    padding: 8px 15px;
    background: #f3f4f6;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    color: #4b5563;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    display: inline-block;
}

.agency-btn:hover {
    background: #e5e7eb;
    border-color: #9ca3af;
}

.agency-btn.active {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

/* Responsive */
@media (max-width: 992px) {
    .sidebar {
        width: 70px;
    }
    .sidebar-header, .user-info, .menu-item span {
        display: none;
    }
    .main-content {
        margin-left: 70px;
    }
    .menu-item {
        justify-content: center;
        padding: 12px;
    }
    .menu-item i {
        font-size: 18px;
    }
    .login-container {
        flex-direction: column;
    }
    .login-left {
        padding: 30px;
    }
}

@media (max-width: 768px) {
    .hero h2 {
        font-size: 2rem;
    }
    .cars-grid {
        grid-template-columns: 1fr;
    }
    .cta-buttons {
        flex-direction: column;
        align-items: center;
    }
    .form-row {
        grid-template-columns: 1fr;
    }
    .top-actions {
        flex-wrap: wrap;
    }
    .stats-grid {
        grid-template-columns: 1fr;
    }
    .nav-public {
        gap: 10px;
    }
    .nav-public a {
        font-size: 0.8rem;
    }
    .login-tabs {
        flex-direction: column;
    }
}

/* Loading */
.spinner {
    width: 30px;
    height: 30px;
    border: 3px solid #f3f3f3;
    border-top: 3px solid var(--primary);
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Style pour super admin consultation seule */
.super-admin-view .btn-icon,
.super-admin-view .btn-action:not(.btn-logout),
.super-admin-view .btn-add {
    display: none !important;
}

.super-admin-view .form-panel {
    opacity: 0.7;
    pointer-events: none;
}

.super-admin-view .card .btn-icon {
    display: none !important;
}
</style>
<script>
// =============================================
// FONCTIONS JAVASCRIPT
// =============================================

// Taux de change
const EXCHANGE_RATE = 240;

function updateCurrency(source, targetId, isEuroToDzd) {
    const value = parseFloat(source.value) || 0;
    const target = document.getElementById(targetId);
    
    if (isEuroToDzd) {
        target.value = (value * EXCHANGE_RATE).toFixed(0);
    } else {
        target.value = (value / EXCHANGE_RATE).toFixed(2);
    }
}

function calculateRentalDays() {
    const start = document.getElementById('start_date');
    const end = document.getElementById('end_date');
    const priceInput = document.getElementById('daily_price');
    const daysSpan = document.getElementById('rental_days');
    const totalSpan = document.getElementById('rental_total');
    
    if (!start.value || !end.value || !priceInput.value) return;
    
    const startDate = new Date(start.value);
    const endDate = new Date(end.value);
    const diffTime = Math.abs(endDate - startDate);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
    
    daysSpan.textContent = diffDays;
    totalSpan.textContent = (diffDays * parseFloat(priceInput.value)).toFixed(2) + ' €';
}

function toggleForm(formId) {
    const form = document.getElementById(formId);
    if (form) {
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
        if (form.style.display === 'block') {
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}

// CORRECTION : Fonction corrigée pour afficher/masquer le formulaire client
function toggleNewClientForm() {
    const form = document.getElementById('client-form');
    if (form) {
        // Réinitialiser le formulaire si on n'est pas en mode édition
        if (!form.querySelector('input[name="client_id"]').value) {
            form.querySelectorAll('input[type="text"], input[type="email"], input[type="tel"]').forEach(input => {
                input.value = '';
            });
        }
        
        // Basculer l'affichage
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
        
        // Scroller vers le formulaire
        if (form.style.display === 'block') {
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}

function updateCarPriceForRental() {
    const select = document.getElementById('car_id');
    if (!select) return;
    const selectedOption = select.options[select.selectedIndex];
    const price = selectedOption ? selectedOption.getAttribute('data-price') || 0 : 0;
    const display = document.getElementById('daily_price_display');
    if (display) {
        display.textContent = parseFloat(price).toFixed(2) + ' €';
    }
    calculateRentalDays();
}

// Fonction pour changer d'agence dans le formulaire de connexion
function selectAgency(agencyId) {
    // Enlever la sélection de toutes les agences
    document.querySelectorAll('.agency-card').forEach(card => {
        card.classList.remove('selected');
    });
    
    // Ajouter la sélection à l'agence cliquée
    document.querySelector(`.agency-card[data-agency-id="${agencyId}"]`).classList.add('selected');
    
    // Mettre à jour le formulaire de connexion
    const selectedAgency = document.querySelector(`.agency-card[data-agency-id="${agencyId}"]`);
    const staffAccounts = selectedAgency.querySelector('.agency-staff').innerHTML;
    
    // Afficher les comptes de démonstration pour cette agence
    document.getElementById('staff-accounts').innerHTML = staffAccounts;
}

// Fonction pour remplir automatiquement les identifiants
function fillCredentials(email, password) {
    document.querySelector('input[name="email"]').value = email;
    document.querySelector('input[name="password"]').value = password;
    
    // Basculer automatiquement sur l'onglet connexion
    switchTab('login');
    
    // Optionnel: Focus sur le bouton de connexion
    setTimeout(() => {
        document.querySelector('button[name="login"]').focus();
    }, 100);
}

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    const startInputs = document.querySelectorAll('input[type="date"]');
    startInputs.forEach(input => {
        if (!input.min) input.min = today;
    });
    
    const dateInputs = document.querySelectorAll('#start_date, #end_date');
    dateInputs.forEach(input => {
        input.addEventListener('change', calculateRentalDays);
    });
    
    const messages = document.querySelectorAll('.message');
    messages.forEach(message => {
        setTimeout(() => {
            message.style.opacity = '0';
            setTimeout(() => {
                if (message.parentNode) {
                    message.parentNode.removeChild(message);
                }
            }, 500);
        }, 5000);
    });
    
    updateCarPriceForRental();
    
    // Sélectionner la première agence par défaut (Super Admin en premier)
    const superAdminAgency = document.querySelector('.agency-card[data-agency-id="0"]');
    if (superAdminAgency) {
        selectAgency(0);
    }
});
</script>
</head>
<body>

<?php if (!$loggedIn): ?>

<?php 
// Si on est sur la page de connexion staff
if (isset($_GET['login'])): 
    // Récupérer les agences actives - Super Admin en premier, puis Paris, puis les autres
    $agencies = $pdo->query("SELECT * FROM agencies WHERE status = 'active' ORDER BY 
        CASE WHEN name LIKE '%Paris%' THEN 1 ELSE 2 END, 
        city")->fetchAll();
?>
<div class="login-page">
    <div class="login-container">
        <div class="login-left">
            <h1>
                <div style="width: 60px; height: 60px; background: white; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: var(--primary); font-size: 24px;">
                    <i class="fas fa-car"></i>
                </div>
                BF Car Rent System
            </h1>
            <p>Système de gestion multi-agence pour la location de voitures. Connectez-vous en fonction de votre rôle et de votre agence.</p>
            
            <div class="login-features">
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="feature-text">
                        <h4>Sécurité et Confidentialité</h4>
                        <p>Accès sécurisé par rôle et par agence</p>
                    </div>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-network-wired"></i>
                    </div>
                    <div class="feature-text">
                        <h4>Réseau Multi-Agences</h4>
                        <p>Gérez plusieurs agences depuis une seule plateforme</p>
                    </div>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="feature-text">
                        <h4>Rapports en Temps Réel</h4>
                        <p>Suivez vos performances et statistiques</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="login-right">
            <div class="login-tabs">
                <button class="tab-btn active" onclick="switchTab('agency')">
                    <i class="fas fa-building"></i> Sélectionnez votre agence
                </button>
                <button class="tab-btn" onclick="switchTab('login')">
                    <i class="fas fa-sign-in-alt"></i> Connexion
                </button>
            </div>
            
            <div id="agency-tab">
                <h2 style="font-size: 1.5rem; margin-bottom: 20px; color: #333;">Sélectionnez votre agence</h2>
                <p style="color: #666; margin-bottom: 30px;">Choisissez l'agence dans laquelle vous travaillez pour voir les comptes de démonstration disponibles.</p>
                
                <div class="agency-selection">
                    <!-- Carte spéciale pour le super admin en premier -->
                    <div class="agency-card" data-agency-id="0" onclick="selectAgency(0)">
                        <h4 style="color: var(--primary);">Super Administrateur</h4>
                        <p><i class="fas fa-crown"></i> Accès à toutes les agences</p>
                        <p><i class="fas fa-globe"></i> Gestion complète du système</p>
                        
                        <div class="agency-staff" style="display: none;">
                            <div class="staff-account">
                                <strong>BOUNOUARA Farah</strong><br>
                                <span>Email: farah@system.com</span><br>
                                <span>Rôle: Super Administrateur</span><br>
                                <button type="button" onclick="fillCredentials('farah@system.com', 'superadmin123')" 
                                        style="margin-top: 8px; padding: 6px 12px; background: var(--primary); color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 0.8rem;">
                                    <i class="fas fa-magic"></i> Remplir automatiquement
                                </button>
                                <span style="display: inline-block; padding: 2px 6px; background: #dc2626; color: white; border-radius: 3px; font-size: 0.75rem; margin-top: 3px;">
                                    Super Admin
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <?php 
                    // Réorganiser les agences pour mettre Paris en premier
                    usort($agencies, function($a, $b) {
                        if (strpos($a['name'], 'Paris') !== false) return -1;
                        if (strpos($b['name'], 'Paris') !== false) return 1;
                        return strcmp($a['city'], $b['city']);
                    });
                    
                    foreach($agencies as $agency): 
                        // Récupérer les staff de cette agence
                        $stmt = $pdo->prepare("SELECT * FROM staff WHERE agency_id = ? ORDER BY role");
                        $stmt->execute([$agency['agency_id']]);
                        $staff_members = $stmt->fetchAll();
                    ?>
                    <div class="agency-card" data-agency-id="<?= $agency['agency_id'] ?>" onclick="selectAgency(<?= $agency['agency_id'] ?>)">
                        <h4><?= htmlspecialchars($agency['name']) ?></h4>
                        <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($agency['address']) ?>, <?= htmlspecialchars($agency['city']) ?></p>
                        <p class="agency-phone"><i class="fas fa-phone"></i> <?= htmlspecialchars($agency['phone']) ?></p>
                        
                        <div class="agency-staff" style="display: none;">
                            <?php 
                            // Tableau des mots de passe par email (correspond aux données d'insertion)
                            $password_map = [
                                'farah@system.com' => 'superadmin123',
                                'marie.dupont@bfcarrent.com' => 'admin123',
                                'lucas.girard@bfcarrent.com' => 'agent123',
                                'emma.petit@bfcarrent.com' => 'mech123',
                                'sophie.leroy@bfcarrent.com' => 'admin456',
                                'thomas.moreau@bfcarrent.com' => 'agent456',
                                'jean.martin@bfcarrent.com' => 'admin789',
                                'camille.roux@bfcarrent.com' => 'agent789',
                                'antoine.lefevre@bfcarrent.com' => 'admin101',
                                'chloe.michel@bfcarrent.com' => 'agent101',
                                'nicolas.fournier@autopremium.com' => 'admin202',
                                'julie.girard@autopremium.com' => 'agent202'
                            ];
                            
                            foreach($staff_members as $staff): 
                                $password_demo = $password_map[$staff['email']] ?? 'password123';
                            ?>
                            <div class="staff-account">
                                <strong><?= htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']) ?></strong><br>
                                <span>Email: <?= htmlspecialchars($staff['email']) ?></span><br>
                                <span>Rôle: <?= ucfirst($staff['role']) ?></span><br>
                                <button type="button" onclick="fillCredentials('<?= $staff['email'] ?>', '<?= $password_demo ?>')" 
                                        style="margin-top: 8px; padding: 6px 12px; background: var(--primary); color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 0.8rem;">
                                    <i class="fas fa-magic"></i> Remplir automatiquement
                                </button>
                                <span style="display: inline-block; padding: 2px 6px; background: #e5e7eb; border-radius: 3px; font-size: 0.75rem; margin-top: 3px;">
                                    <?= ucfirst($staff['role']) ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="margin-top: 30px; padding: 20px; background: #f8fafc; border-radius: 8px;">
                    <h4 style="font-size: 1rem; margin-bottom: 10px; color: #333;"><i class="fas fa-info-circle"></i> Instructions de connexion</h4>
                    <p style="color: #666; font-size: 0.9rem; line-height: 1.5;">
                        1. Cliquez sur votre agence ci-dessus<br>
                        2. Les comptes de démonstration s'afficheront<br>
                        3. Cliquez sur "Remplir automatiquement" pour le compte que vous souhaitez utiliser<br>
                        4. Vous serez redirigé vers le formulaire de connexion avec les identifiants pré-remplis
                    </p>
                </div>
            </div>
            
            <div id="login-tab" style="display: none;">
                <div class="login-box">
                    <div class="login-header">
                        <div class="logo-icon">
                            <i class="fas fa-car"></i>
                        </div>
                        <h2>Connexion Staff</h2>
                        <p>Entrez vos identifiants de connexion</p>
                    </div>
                    
                    <?php if (isset($login_error)): ?>
                    <div class="message error">
                        <i class="fas fa-exclamation-circle"></i> <?= $login_error ?>
                    </div>
                    <?php endif; ?>
                    
                    <div style="margin-bottom: 25px; padding: 15px; background: #f0f9ff; border-radius: 6px; border: 1px solid #bae6fd;">
                        <h4 style="font-size: 0.9rem; margin-bottom: 10px; color: #0369a1;"><i class="fas fa-users"></i> Comptes de démonstration</h4>
                        <p style="color: #666; font-size: 0.85rem; margin-bottom: 10px;">
                            Sélectionnez une agence pour voir les comptes disponibles. Cliquez sur "Remplir automatiquement" pour pré-remplir le formulaire.
                        </p>
                        <div id="staff-accounts">
                            <!-- Les comptes seront insérés ici par JavaScript -->
                        </div>
                    </div>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label>Email professionnel</label>
                            <input type="email" name="email" class="form-control" placeholder="ex: prenom.nom@agence.com" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Mot de passe</label>
                            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                        </div>
                        
                        <button type="submit" name="login" class="btn-submit" style="width: 100%; margin-top: 20px;">
                            <i class="fas fa-sign-in-alt"></i> Se connecter
                        </button>
                    </form>
                    
                    <div style="margin-top: 25px; padding-top: 15px; border-top: 1px solid #e2e8f0; text-align: center;">
                        <a href="?" style="color: var(--primary); text-decoration: none; font-weight: 600;">
                            <i class="fas fa-arrow-left"></i> Retour à l'accueil public
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function switchTab(tabName) {
    // Mettre à jour les onglets
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Masquer tous les contenus d'onglets
    document.getElementById('agency-tab').style.display = 'none';
    document.getElementById('login-tab').style.display = 'none';
    
    // Afficher l'onglet sélectionné
    if (tabName === 'agency') {
        document.querySelector('.tab-btn[onclick="switchTab(\'agency\')"]').classList.add('active');
        document.getElementById('agency-tab').style.display = 'block';
    } else {
        document.querySelector('.tab-btn[onclick="switchTab(\'login\')"]').classList.add('active');
        document.getElementById('login-tab').style.display = 'block';
    }
}
</script>

<?php else: ?>
<!-- ============================================= -->
<!-- PAGE D'ACCUEIL PUBLIQUE -->
<!-- ============================================= -->
<div class="homepage">
    <header class="public-header">
        <div class="logo">
            <div class="logo-icon">
                <i class="fas fa-car"></i>
            </div>
            <div class="logo-text">
                <h1>BF Car Rent System</h1>
                <p>Réseau de locations automobiles</p>
            </div>
        </div>
        
        <nav class="nav-public">
            <a href="#accueil">Accueil</a>
            <a href="#voitures">Nos Voitures</a>
            <a href="#agences">Nos Agences</a>
            <a href="#contact">Contact</a>
            <a href="?login" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Espace Staff
            </a>
        </nav>
    </header>

    <section class="hero">
        <h2>Réseau de locations automobiles premium</h2>
        <p>Découvrez notre réseau d'agences partenaires et trouvez la voiture parfaite pour vos déplacements. Plusieurs agences, une seule qualité de service.</p>
        
        <div class="cta-buttons">
            <a href="#voitures" class="btn-primary">
                <i class="fas fa-car"></i> Voir nos voitures
            </a>
            <a href="#contact" class="btn-secondary">
                <i class="fas fa-envelope"></i> Nous contacter
            </a>
        </div>
    </section>

    <section id="voitures" class="cars-section">
        <div class="section-title">
            <h3>Voitures Disponibles dans Toutes nos Agences</h3>
            <p>Parcourez notre sélection de véhicules disponibles dans l'ensemble de notre réseau</p>
        </div>
        
        <div class="cars-grid">
            <?php 
            $available_cars = $pdo->query("
                SELECT c.*, a.name as agency_name, a.city 
                FROM cars c 
                JOIN agencies a ON c.agency_id = a.agency_id 
                WHERE c.status = 'available' 
                ORDER BY a.city, c.brand, c.model 
                LIMIT 9
            ")->fetchAll();
            foreach($available_cars as $car): 
            ?>
            <div class="car-card">
                <div class="car-header">
                    <div class="car-title">
                        <h4><?= htmlspecialchars($car['brand']) ?> <?= htmlspecialchars($car['model']) ?></h4>
                        <div class="car-meta">
                            <span><i class="fas fa-calendar-alt"></i> <?= $car['year'] ?></span>
                            <span><i class="fas fa-tachometer-alt"></i> <?= number_format($car['mileage']) ?> km</span>
                        </div>
                    </div>
                    <div class="car-status status-available">Disponible</div>
                </div>
                
                <div style="margin-bottom: 10px;">
                    <span style="background: #e0f2fe; color: #0369a1; padding: 4px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: 600;">
                        <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($car['city']) ?>
                    </span>
                </div>
                
                <div class="car-details">
                    <div class="detail-item">
                        <i class="fas fa-palette"></i>
                        <span><?= $car['color'] ?></span>
                    </div>
                    <div class="detail-item">
                        <i class="fas fa-id-card"></i>
                        <span><?= $car['license_plate'] ?></span>
                    </div>
                    <div class="detail-item">
                        <i class="fas fa-building"></i>
                        <span><?= htmlspecialchars($car['agency_name']) ?></span>
                    </div>
                </div>
                
                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e2e8f0;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div class="price-day"><?= number_format($car['daily_price'], 0) ?> €</div>
                            <span class="price-unit">par jour</span>
                        </div>
                        <button type="button" onclick="showReservationForm(<?= $car['agency_id'] ?>)" class="btn-action" style="padding: 8px 16px; font-size: 0.9rem;">
                            <i class="fas fa-calendar-check"></i> Demande de réservation
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div style="text-align: center; margin-top: 40px;">
            <a href="#agences" class="btn-primary" style="padding: 12px 30px;">
                <i class="fas fa-search"></i> Voir toutes nos agences
            </a>
        </div>
    </section>

    <section id="agences" class="info-section">
        <div class="section-title">
            <h3>Nos Agences Partenaires</h3>
            <p>Un réseau d'agences de location réparties dans toute la France</p>
        </div>
        
        <div class="info-grid">
            <?php 
            $agencies = $pdo->query("
                SELECT a.*, 
                (SELECT COUNT(*) FROM cars c WHERE c.agency_id = a.agency_id AND c.status = 'available') as available_cars,
                (SELECT COUNT(*) FROM staff s WHERE s.agency_id = a.agency_id) as staff_count
                FROM agencies a 
                WHERE a.status = 'active'
                ORDER BY a.city
            ")->fetchAll();
            
            foreach($agencies as $agency):
            ?>
            <div class="info-card">
                <div class="info-icon">
                    <i class="fas fa-building"></i>
                </div>
                <h4><?= htmlspecialchars($agency['name']) ?></h4>
                <p style="color: var(--primary); font-weight: 600; margin-bottom: 8px;">
                    <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($agency['city']) ?>
                </p>
                <p style="margin-bottom: 10px; font-size: 0.9rem;">
                    <i class="fas fa-phone"></i> <?= htmlspecialchars($agency['phone']) ?><br>
                    <i class="fas fa-envelope"></i> <?= htmlspecialchars($agency['email']) ?>
                </p>
                <div style="display: flex; justify-content: space-between; margin-top: 15px; font-size: 0.85rem;">
                    <span><i class="fas fa-car"></i> <?= $agency['available_cars'] ?> voitures</span>
                    <span><i class="fas fa-users"></i> <?= $agency['staff_count'] ?> employés</span>
                </div>
                <a href="#contact" style="display: inline-block; margin-top: 15px; color: var(--primary); font-weight: 600; text-decoration: none;">
                    <i class="fas fa-external-link-alt"></i> Contacter cette agence
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="contact" class="contact-section">
        <div class="section-title" style="color: white;">
            <h3>Demande de réservation</h3>
            <p>Remplissez ce formulaire pour faire une demande de réservation. Nous vous contacterons pour confirmation.</p>
        </div>
        
        <?php if (isset($reservation_success) && $reservation_success): ?>
        <div class="message success" style="max-width: 600px; margin: 0 auto 30px;">
            <i class="fas fa-check-circle"></i> <?= $reservation_message ?>
        </div>
        <?php elseif (isset($reservation_error)): ?>
        <div class="message error" style="max-width: 600px; margin: 0 auto 30px;">
            <i class="fas fa-exclamation-circle"></i> <?= $reservation_error ?>
        </div>
        <?php endif; ?>
        
        <div class="contact-grid">
            <div class="contact-info">
                <h3>Comment ça marche ?</h3>
                <p>Notre processus de réservation en 3 étapes simples :</p>
                
                <div style="margin-top: 20px;">
                    <div style="display: flex; align-items: start; gap: 15px; margin-bottom: 20px;">
                        <div style="width: 30px; height: 30px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">1</div>
                        <div>
                            <h4 style="font-size: 1rem; margin-bottom: 5px;">Demande en ligne</h4>
                            <p style="color: rgba(255, 255, 255, 0.8); font-size: 0.9rem;">Remplissez le formulaire avec vos informations et vos dates souhaitées.</p>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: start; gap: 15px; margin-bottom: 20px;">
                        <div style="width: 30px; height: 30px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">2</div>
                        <div>
                            <h4 style="font-size: 1rem; margin-bottom: 5px;">Confirmation</h4>
                            <p style="color: rgba(255, 255, 255, 0.8); font-size: 0.9rem;">Nous vérifions la disponibilité et vous contactons sous 24h pour confirmation.</p>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: start; gap: 15px;">
                        <div style="width: 30px; height: 30px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">3</div>
                        <div>
                            <h4 style="font-size: 1rem; margin-bottom: 5px;">Retrait du véhicule</h4>
                            <p style="color: rgba(255, 255, 255, 0.8); font-size: 0.9rem;">Récupérez votre voiture à l'agence sélectionnée avec vos documents.</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="contact-form">
                <h4 style="margin-bottom: 20px;">Formulaire de demande de réservation</h4>
                <form method="POST" id="reservationForm">
                    <input type="hidden" name="reservation_request" value="1">
                    
                    <div class="form-group">
                        <label>Agence souhaitée</label>
                        <select name="agency" id="reservation_agency" class="form-control" required>
                            <option value="">Sélectionner une agence</option>
                            <?php foreach($agencies as $agency): ?>
                            <option value="<?= $agency['agency_id'] ?>"><?= htmlspecialchars($agency['name']) ?> - <?= $agency['city'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div class="form-group">
                            <label>Date de début</label>
                            <input type="date" name="start_date" class="form-control" required min="<?= date('Y-m-d') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Date de fin</label>
                            <input type="date" name="end_date" class="form-control" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Votre nom complet</label>
                        <input type="text" name="client_name" class="form-control" placeholder="Prénom Nom" required>
                    </div>
                    
                    <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div class="form-group">
                            <label>Votre email</label>
                            <input type="email" name="client_email" class="form-control" placeholder="exemple@email.com" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Votre téléphone</label>
                            <input type="tel" name="client_phone" class="form-control" placeholder="06 12 34 56 78" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Message complémentaire (optionnel)</label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Informations complémentaires, besoins spécifiques..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Envoyer la demande
                    </button>
                </form>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="footer-grid">
            <div class="footer-col">
                <h4>BF Car Rent System</h4>
                <p>Réseau national de locations automobiles premium. Plusieurs agences, une seule qualité de service.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            
            <div class="footer-col">
                <h4>Liens rapides</h4>
                <ul class="footer-links">
                    <li><a href="#accueil"><i class="fas fa-chevron-right"></i> Accueil</a></li>
                    <li><a href="#voitures"><i class="fas fa-chevron-right"></i> Nos voitures</a></li>
                    <li><a href="#agences"><i class="fas fa-chevron-right"></i> Nos agences</a></li>
                    <li><a href="#contact"><i class="fas fa-chevron-right"></i> Demande de réservation</a></li>
                    <li><a href="?login"><i class="fas fa-chevron-right"></i> Espace Staff</a></li>
                </ul>
            </div>
            
            <div class="footer-col">
                <h4>Statistiques</h4>
                <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">
                    <p><i class="fas fa-building"></i> <?= $pdo->query("SELECT COUNT(*) FROM agencies WHERE status = 'active'")->fetchColumn() ?> agences actives</p>
                    <p><i class="fas fa-car"></i> <?= $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'available'")->fetchColumn() ?> voitures disponibles</p>
                    <p><i class="fas fa-users"></i> <?= $pdo->query("SELECT COUNT(*) FROM staff")->fetchColumn() ?> employés</p>
                </div>
            </div>
        </div>
        
        <div class="copyright">
            &copy; 2024 BF Car Rent System. Tous droits réservés. | Système développé par BOUNOUARA Farah
        </div>
    </footer>
</div>

<script>
function showReservationForm(agencyId) {
    document.getElementById('reservation_agency').value = agencyId;
    
    // Scroller vers le formulaire
    document.getElementById('contact').scrollIntoView({ behavior: 'smooth' });
    
    // Mettre en surbrillance le formulaire
    const form = document.querySelector('.contact-form');
    form.style.boxShadow = '0 0 0 3px rgba(220, 38, 38, 0.3)';
    setTimeout(() => {
        form.style.boxShadow = '';
    }, 2000);
}

// Initialisation pour la page publique
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    const startInputs = document.querySelectorAll('input[type="date"]');
    startInputs.forEach(input => {
        if (!input.min) input.min = today;
    });
});
</script>

<?php endif; ?>

<?php else: ?>
<!-- ============================================= -->
<!-- INTERFACE ADMINISTRATION (Dashboard) -->
<!-- ============================================= -->
<div class="dashboard-container <?= $is_super_admin && !in_array($section, ['agencies', 'dashboard', 'staff']) ? 'super-admin-view' : '' ?>">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <div class="sidebar-logo-icon">
                    <i class="fas fa-car"></i>
                </div>
                <div class="sidebar-logo-text">
                    <h3><?= htmlspecialchars($selected_agency_name) ?></h3>
                    <p style="font-size: 0.8rem; color: rgba(255,255,255,0.7);">
                        <?= $is_super_admin ? 'Super Admin Panel' : ucfirst($role) . ' Panel' ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="user-profile">
            <div class="user-avatar">
                <?= strtoupper(substr($staff['first_name'], 0, 1) . substr($staff['last_name'], 0, 1)) ?>
            </div>
            <div class="user-info">
                <h4><?= htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']) ?></h4>
                <p><?= $is_super_admin ? 'Super Administrateur' : ucfirst($role) . ' - ' . htmlspecialchars($agency_name) ?></p>
            </div>
        </div>
        
        <nav class="sidebar-menu">
            <a href="?section=dashboard" class="menu-item <?= $section == 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Tableau de bord</span>
            </a>
            
            <?php if ($is_super_admin): ?>
            <a href="?section=agencies" class="menu-item <?= $section == 'agencies' ? 'active' : '' ?>">
                <i class="fas fa-building"></i>
                <span>Gestion des agences</span>
            </a>
            <?php endif; ?>
            
            <?php if (in_array('cars', $allowed) && $role !== 'mechanic'): // MÉCANICIEN: ne voit pas les voitures ?>
            <a href="?section=cars" class="menu-item <?= $section == 'cars' ? 'active' : '' ?>">
                <i class="fas fa-car"></i>
                <span>Voitures</span>
            </a>
            <?php endif; ?>
            
            <?php if (in_array('clients', $allowed) && $role !== 'mechanic'): // MÉCANICIEN: ne voit pas les clients ?>
            <a href="?section=clients" class="menu-item <?= $section == 'clients' ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Clients</span>
            </a>
            <?php endif; ?>
            
            <?php if (in_array('rentals', $allowed) && $role !== 'mechanic'): // MÉCANICIEN: ne voit pas les locations ?>
            <a href="?section=rentals" class="menu-item <?= $section == 'rentals' ? 'active' : '' ?>">
                <i class="fas fa-calendar-check"></i>
                <span>Locations</span>
            </a>
            <?php endif; ?>
            
            <?php if (in_array('payments', $allowed) && $role !== 'mechanic'): // MÉCANICIEN: ne voit pas les paiements ?>
            <a href="?section=payments" class="menu-item <?= $section == 'payments' ? 'active' : '' ?>">
                <i class="fas fa-euro-sign"></i>
                <span>Paiements</span>
            </a>
            <?php endif; ?>
            
            <?php if (in_array('staff', $allowed) && $role !== 'mechanic'): // MÉCANICIEN: ne voit pas l'équipe ?>
            <a href="?section=staff" class="menu-item <?= $section == 'staff' ? 'active' : '' ?>">
                <i class="fas fa-user-tie"></i>
                <span>Équipe</span>
            </a>
            <?php endif; ?>
            
            <?php if (in_array('maintenance', $allowed)): // MÉCANICIEN: peut voir la maintenance ?>
            <a href="?section=maintenance" class="menu-item <?= $section == 'maintenance' ? 'active' : '' ?>">
                <i class="fas fa-tools"></i>
                <span>Maintenance</span>
            </a>
            <?php endif; ?>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="breadcrumb">
                <h1>
                    <?= match($section) {
                        'dashboard' => 'Tableau de bord',
                        'agencies' => 'Gestion des agences',
                        'cars' => 'Gestion des voitures',
                        'clients' => 'Gestion des clients',
                        'rentals' => 'Gestion des locations',
                        'payments' => 'Gestion des paiements',
                        'staff' => 'Gestion de l\'équipe',
                        'maintenance' => 'Atelier de maintenance',
                        default => 'Dashboard'
                    } ?>
                </h1>
                <p>
                    <?php if ($is_super_admin && $section != 'agencies' && $section != 'staff'): ?>
                    <i class="fas fa-crown"></i> Super Administrateur | Mode consultation seule |
                    <i class="fas fa-building"></i> 
                    <?= htmlspecialchars($selected_agency_name) ?>
                    <?php else: ?>
                    <i class="fas fa-building"></i> 
                    <?= htmlspecialchars($agency_name) ?> 
                    | <i class="fas fa-user"></i> 
                    <?= htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']) ?> 
                    (<?= ucfirst($role) ?>) 
                    | ID Agence: <?= $current_agency_id ?>
                    <?php endif; ?>
                </p>
            </div>
            
            <div class="top-actions">
                <?php if ($is_super_admin): ?>
                <!-- Sélecteur d'agence pour le super admin -->
                <div class="agency-selector" style="margin-right: 10px;">
                    <h4><i class="fas fa-exchange-alt"></i> Agence active:</h4>
                    <div class="agency-buttons">
                        <a href="?<?= $_SERVER['QUERY_STRING'] ?>&change_agency=0" class="agency-btn <?= $selected_agency_id == 0 ? 'active' : '' ?>">
                            Toutes les agences
                        </a>
                        <?php 
                        $all_agencies = $pdo->query("SELECT * FROM agencies WHERE status = 'active' ORDER BY city")->fetchAll();
                        foreach($all_agencies as $ag): ?>
                        <a href="?<?= $_SERVER['QUERY_STRING'] ?>&change_agency=<?= $ag['agency_id'] ?>" class="agency-btn <?= $selected_agency_id == $ag['agency_id'] ? 'active' : '' ?>">
                            <?= htmlspecialchars($ag['city']) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($section === 'rentals' && !$is_super_admin && $role !== 'mechanic'): ?>
                <a href="?section=rentals&new_rental=1" class="btn-action">
                    <i class="fas fa-plus"></i> Nouvelle location
                </a>
                <?php endif; ?>
                
                <?php if ($section === 'cars' && !$is_super_admin && $role !== 'mechanic'): ?>
                <a href="?section=cars&new_car=1" class="btn-action">
                    <i class="fas fa-plus"></i> Ajouter voiture
                </a>
                <?php endif; ?>
                
                <?php if ($section === 'clients' && !$is_super_admin && $role !== 'mechanic'): ?>
                <button onclick="toggleNewClientForm()" class="btn-action">
                    <i class="fas fa-plus"></i> Nouveau client
                </button>
                <?php endif; ?>
                
                <?php if ($section === 'payments' && !$is_super_admin && $role !== 'mechanic'): ?>
                <button onclick="toggleForm('payment-form')" class="btn-action">
                    <i class="fas fa-plus"></i> Nouveau paiement
                </button>
                <?php endif; ?>
                
                <?php if ($section === 'maintenance' && !$is_super_admin): ?>
                <button onclick="toggleForm('maintenance-form')" class="btn-action">
                    <i class="fas fa-plus"></i> Nouvelle maintenance
                </button>
                <?php endif; ?>
                
                <?php if ($section === 'staff' && (($role === 'admin' && !$is_super_admin && $role !== 'mechanic') || ($is_super_admin && $section === 'staff'))): ?>
                <a href="?section=staff&new_staff=1" class="btn-action">
                    <i class="fas fa-plus"></i> Nouveau membre
                </a>
                <?php endif; ?>
                
                <?php if ($is_super_admin && $section === 'agencies'): ?>
                <a href="?section=agencies&new_agency=1" class="btn-action">
                    <i class="fas fa-plus"></i> Nouvelle agence
                </a>
                <?php endif; ?>
                
                <a href="?logout" class="btn-action btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
        <?= $message ?>
        <?php endif; ?>

        <!-- ============================================= -->
        <!-- SECTION DASHBOARD -->
        <!-- ============================================= -->
        <?php if ($section === 'dashboard'): ?>
        <div class="content-area">
            <div class="section-header">
                <h2><i class="fas fa-tachometer-alt"></i> Tableau de bord</h2>
            </div>
            
            <div class="stats-grid">
                <?php if ($is_super_admin): ?>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="stat-value">
                        <?= $pdo->query("SELECT COUNT(*) FROM agencies WHERE status = 'active'")->fetchColumn() ?>
                    </div>
                    <div class="stat-label">Agences actives</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-car"></i>
                    </div>
                    <?php 
                    $total_cars = $pdo->query("SELECT COUNT(*) FROM cars")->fetchColumn();
                    ?>
                    <div class="stat-value"><?= $total_cars ?></div>
                    <div class="stat-label">Total voitures</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <?php 
                    $total_clients = $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
                    ?>
                    <div class="stat-value"><?= $total_clients ?></div>
                    <div class="stat-label">Total clients</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <?php 
                    $total_rentals = $pdo->query("SELECT COUNT(*) FROM rentals")->fetchColumn();
                    ?>
                    <div class="stat-value"><?= $total_rentals ?></div>
                    <div class="stat-label">Total locations</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-euro-sign"></i>
                    </div>
                    <?php 
                    $total_revenue = $pdo->query("SELECT SUM(total_price) FROM rentals WHERE status = 'completed'")->fetchColumn() ?: 0;
                    ?>
                    <div class="stat-value"><?= number_format($total_revenue, 0) ?> €</div>
                    <div class="stat-label">CA total réseau</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <?php 
                    $total_staff = $pdo->query("SELECT COUNT(*) FROM staff")->fetchColumn();
                    ?>
                    <div class="stat-value"><?= $total_staff ?></div>
                    <div class="stat-label">Total employés</div>
                </div>
                <?php else: ?>
                <!-- Statistiques pour les autres rôles -->
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-car"></i>
                    </div>
                    <div class="stat-value">
                        <?php $stmt = $pdo->prepare("SELECT COUNT(*) FROM cars WHERE status = 'available' AND agency_id = ?");
                        $stmt->execute([$current_agency_id]);
                        echo $stmt->fetchColumn(); ?>
                    </div>
                    <div class="stat-label">Voitures disponibles</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-value">
                        <?php $stmt = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE status = 'active' AND agency_id = ?");
                        $stmt->execute([$current_agency_id]);
                        echo $stmt->fetchColumn(); ?>
                    </div>
                    <div class="stat-label">Locations en cours</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value">
                        <?php $stmt = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE agency_id = ?");
                        $stmt->execute([$current_agency_id]);
                        echo $stmt->fetchColumn(); ?>
                    </div>
                    <div class="stat-label">Clients actifs</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-euro-sign"></i>
                    </div>
                    <?php 
                    $stmt = $pdo->prepare("SELECT SUM(total_price) FROM rentals WHERE status = 'completed' AND agency_id = ?");
                    $stmt->execute([$current_agency_id]);
                    $revenue = $stmt->fetchColumn() ?: 0;
                    ?>
                    <div class="stat-value"><?= number_format($revenue, 0) ?> €</div>
                    <div class="stat-label">Chiffre d'affaires</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-car-crash"></i>
                    </div>
                    <div class="stat-value">
                        <?php $stmt = $pdo->prepare("SELECT COUNT(*) FROM cars WHERE status = 'maintenance' AND agency_id = ?");
                        $stmt->execute([$current_agency_id]);
                        echo $stmt->fetchColumn(); ?>
                    </div>
                    <div class="stat-label">En maintenance</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-value">
                        <?php $stmt = $pdo->prepare("SELECT COUNT(*) FROM staff WHERE agency_id = ?");
                        $stmt->execute([$current_agency_id]);
                        echo $stmt->fetchColumn(); ?>
                    </div>
                    <div class="stat-label">Membres équipe</div>
                </div>
                <?php endif; ?>
            </div>

            <div class="section-header">
                <h2><i class="fas fa-history"></i> Dernières locations</h2>
            </div>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <?php if ($is_super_admin && $selected_agency_id == 0): ?>
                        <th>Agence</th>
                        <?php endif; ?>
                        <th>Client</th>
                        <th>Voiture</th>
                        <th>Période</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($is_super_admin) {
                        $agency_condition = ($selected_agency_id > 0) ? "WHERE r.agency_id = $selected_agency_id" : "";
                        $query = "
                            SELECT r.*, c.first_name, c.last_name, ca.brand, ca.model, a.name as agency_name 
                            FROM rentals r 
                            JOIN clients c ON r.client_id = c.client_id 
                            JOIN cars ca ON r.car_id = ca.car_id 
                            JOIN agencies a ON r.agency_id = a.agency_id 
                            $agency_condition
                            ORDER BY r.created_at DESC 
                            LIMIT 10
                        ";
                        $recent_rentals = $pdo->query($query)->fetchAll();
                    } else if ($role !== 'mechanic') {
                        $query = "
                            SELECT r.*, c.first_name, c.last_name, ca.brand, ca.model 
                            FROM rentals r 
                            JOIN clients c ON r.client_id = c.client_id 
                            JOIN cars ca ON r.car_id = ca.car_id 
                            WHERE r.agency_id = ? 
                            ORDER BY r.created_at DESC 
                            LIMIT 10
                        ";
                        $stmt = $pdo->prepare($query);
                        $stmt->execute([$current_agency_id]);
                        $recent_rentals = $stmt->fetchAll();
                    } else {
                        $recent_rentals = [];
                    }
                    
                    if (count($recent_rentals) === 0): ?>
                    <tr>
                        <td colspan="<?= ($is_super_admin && $selected_agency_id == 0) ? '7' : '6' ?>" class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h4>Aucune location</h4>
                            <p>Commencez par créer votre première location</p>
                            <?php if (!$is_super_admin && $role !== 'mechanic'): ?>
                            <a href="?section=rentals&new_rental=1" class="btn-action">
                                <i class="fas fa-plus"></i> Créer une location
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php else: 
                    foreach($recent_rentals as $rental): ?>
                    <tr>
                        <?php if ($is_super_admin && $selected_agency_id == 0): ?>
                        <td>
                            <?= htmlspecialchars($rental['agency_name']) ?>
                        </td>
                        <?php endif; ?>
                        <td>
                            <strong><?= htmlspecialchars($rental['first_name'] . ' ' . $rental['last_name']) ?></strong>
                        </td>
                        <td><?= htmlspecialchars($rental['brand'] . ' ' . $rental['model']) ?></td>
                        <td>
                            <?= date('d/m', strtotime($rental['start_date'])) ?> 
                            au <?= date('d/m', strtotime($rental['end_date'])) ?>
                        </td>
                        <td style="font-weight: bold; color: var(--primary);">
                            <?= number_format($rental['total_price'], 2) ?> €
                        </td>
                        <td>
                            <span class="badge <?= 
                                $rental['status'] == 'active' ? 'badge-success' : 
                                ($rental['status'] == 'completed' ? 'badge-info' : 'badge-danger') 
                            ?>">
                                <?= $rental['status'] == 'active' ? 'En cours' : 
                                   ($rental['status'] == 'completed' ? 'Terminée' : 'Annulée') ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!$is_super_admin && $role !== 'mechanic'): ?>
                            <a href="?section=rentals&edit_rental=<?= $rental['rental_id'] ?>" class="btn-icon btn-edit" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </a>
                            <?php if ($rental['status'] == 'active'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="rental_id" value="<?= $rental['rental_id'] ?>">
                                <input type="hidden" name="car_id" value="<?= $rental['car_id'] ?>">
                                <button type="submit" name="complete_rental" class="btn-icon btn-complete" title="Terminer la location" onclick="return confirm('Marquer cette location comme terminée ?')">
                                    <i class="fas fa-check"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; 
                    endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!-- SECTION GESTION DES AGENCES (Super Admin seulement) -->
        <!-- ============================================= -->
        <?php if ($section === 'agencies' && $is_super_admin): ?>
        <div class="content-area">
            <div class="section-header">
                <h2><i class="fas fa-building"></i> Gestion des agences</h2>
                <a href="?section=agencies&new_agency=1" class="btn-add">
                    <i class="fas fa-plus"></i> Nouvelle agence
                </a>
            </div>
            
            <!-- Formulaire agence -->
            <?php if (isset($_GET['new_agency']) || $edit_agency): ?>
            <div id="agency-form" class="form-panel">
                <h3><i class="fas fa-building"></i> <?= $edit_agency ? 'Modifier agence' : 'Nouvelle agence' ?></h3>
                <form method="POST">
                    <input type="hidden" name="agency_id" value="<?= $edit_agency['agency_id'] ?? '' ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nom de l'agence</label>
                            <input type="text" name="name" class="form-control" 
                                   value="<?= $edit_agency['name'] ?? '' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Ville</label>
                            <input type="text" name="city" class="form-control" 
                                   value="<?= $edit_agency['city'] ?? '' ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Adresse</label>
                            <textarea name="address" class="form-control" rows="2" required><?= $edit_agency['address'] ?? '' ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Téléphone</label>
                            <input type="tel" name="phone" class="form-control" 
                                   value="<?= $edit_agency['phone'] ?? '' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= $edit_agency['email'] ?? '' ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Statut</label>
                            <select name="status" class="form-control" required>
                                <option value="active" <?= ($edit_agency['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= ($edit_agency['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="save_agency" class="btn-save">
                            <i class="fas fa-save"></i> <?= $edit_agency ? 'Modifier' : 'Ajouter' ?>
                        </button>
                        <a href="?section=agencies" class="btn-cancel">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                    </div>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Liste des agences -->
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-top: 30px;">
                <?php 
                $agencies_list = $pdo->query("
                    SELECT a.*, 
                    (SELECT COUNT(*) FROM cars c WHERE c.agency_id = a.agency_id) as car_count,
                    (SELECT COUNT(*) FROM staff s WHERE s.agency_id = a.agency_id) as staff_count,
                    (SELECT COUNT(*) FROM clients c WHERE c.agency_id = a.agency_id) as client_count
                    FROM agencies a 
                    ORDER BY a.status DESC, a.city
                ")->fetchAll();
                
                if (count($agencies_list) === 0): ?>
                <div class="empty-state" style="grid-column: 1/-1;">
                    <i class="fas fa-building"></i>
                    <h4>Aucune agence</h4>
                    <p>Commencez par créer votre première agence</p>
                    <a href="?section=agencies&new_agency=1" class="btn-action">
                        <i class="fas fa-plus"></i> Créer une agence
                    </a>
                </div>
                <?php else: 
                foreach($agencies_list as $agency): ?>
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 5px;">
                                <?= htmlspecialchars($agency['name']) ?>
                            </h4>
                            <p style="color: #666666; font-size: 0.9rem;">
                                <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($agency['city']) ?>
                            </p>
                        </div>
                        <span class="badge <?= $agency['status'] == 'active' ? 'badge-success' : 'badge-danger' ?>">
                            <?= $agency['status'] == 'active' ? 'Active' : 'Inactive' ?>
                        </span>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <p style="margin-bottom: 8px; color: #666666; font-size: 0.9rem;">
                            <i class="fas fa-phone"></i> <?= htmlspecialchars($agency['phone']) ?>
                        </p>
                        <p style="color: #666666; font-size: 0.9rem;">
                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($agency['email']) ?>
                        </p>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 20px;">
                        <div style="text-align: center;">
                            <div style="font-size: 1.3rem; font-weight: 900; color: var(--primary);"><?= $agency['car_count'] ?></div>
                            <div style="font-size: 0.8rem; color: #666666;">Voitures</div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 1.3rem; font-weight: 900; color: var(--primary);"><?= $agency['staff_count'] ?></div>
                            <div style="font-size: 0.8rem; color: #666666;">Employés</div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 1.3rem; font-weight: 900; color: var(--primary);"><?= $agency['client_count'] ?></div>
                            <div style="font-size: 0.8rem; color: #666666;">Clients</div>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 8px;">
                        <a href="?section=agencies&edit_agency=<?= $agency['agency_id'] ?>" class="btn-icon btn-edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="?section=agencies&delete_agency=<?= $agency['agency_id'] ?>" 
                           class="btn-icon btn-delete"
                           onclick="return confirm('Supprimer cette agence ? Toutes les données associées seront également supprimées.')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; 
                endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!-- SECTION GESTION DES CLIENTS -->
        <!-- ============================================= -->
        <?php if ($section === 'clients'): ?>
        <div class="content-area">
            <div class="section-header">
                <h2><i class="fas fa-users"></i> Gestion des clients</h2>
                <?php if (!$is_super_admin && $role !== 'mechanic'): ?>
                <button onclick="toggleNewClientForm()" class="btn-add">
                    <i class="fas fa-plus"></i> Nouveau client
                </button>
                <?php endif; ?>
            </div>
            
            <!-- CORRECTION : Formulaire client toujours présent mais masqué par défaut -->
            <?php if (!$is_super_admin && $role !== 'mechanic'): ?>
            <div id="client-form" class="form-panel" style="<?= (isset($_GET['edit_client']) || $edit_client) ? '' : 'display: none;' ?>">
                <h3><i class="fas fa-user-edit"></i> <?= $edit_client ? 'Modifier client' : 'Nouveau client' ?></h3>
                <form method="POST">
                    <input type="hidden" name="client_id" value="<?= $edit_client['client_id'] ?? '' ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Prénom</label>
                            <input type="text" name="first_name" class="form-control" 
                                   value="<?= $edit_client['first_name'] ?? '' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Nom</label>
                            <input type="text" name="last_name" class="form-control" 
                                   value="<?= $edit_client['last_name'] ?? '' ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= $edit_client['email'] ?? '' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Téléphone</label>
                            <input type="tel" name="phone" class="form-control" 
                                   value="<?= $edit_client['phone'] ?? '' ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Numéro de permis</label>
                            <input type="text" name="driver_license" class="form-control" 
                                   value="<?= $edit_client['driver_license'] ?? '' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Adresse</label>
                            <input type="text" name="address" class="form-control" 
                                   value="<?= $edit_client['address'] ?? '' ?>">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="save_client" class="btn-save">
                            <i class="fas fa-save"></i> <?= $edit_client ? 'Modifier' : 'Ajouter' ?>
                        </button>
                        <?php if ($edit_client): ?>
                        <a href="?section=clients" class="btn-cancel">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                        <?php else: ?>
                        <button type="button" onclick="toggleNewClientForm()" class="btn-cancel">
                            <i class="fas fa-times"></i> Annuler
                        </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Liste des clients -->
            <table class="data-table">
                <thead>
                    <tr>
                        <?php if ($is_super_admin && $selected_agency_id == 0): ?>
                        <th>Agence</th>
                        <?php endif; ?>
                        <th>ID</th>
                        <th>Nom complet</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Permis</th>
                        <th>Inscrit le</th>
                        <?php if (!$is_super_admin && $role !== 'mechanic'): ?>
                        <th>Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($is_super_admin) {
                        $agency_condition = ($selected_agency_id > 0) ? "WHERE c.agency_id = $selected_agency_id" : "";
                        $query = "
                            SELECT c.*, a.name as agency_name 
                            FROM clients c 
                            LEFT JOIN agencies a ON c.agency_id = a.agency_id 
                            $agency_condition
                            ORDER BY c.registration_date DESC
                        ";
                        $clients = $pdo->query($query)->fetchAll();
                    } else if ($role !== 'mechanic') {
                        $stmt = $pdo->prepare("SELECT * FROM clients WHERE agency_id = ? ORDER BY registration_date DESC");
                        $stmt->execute([$current_agency_id]);
                        $clients = $stmt->fetchAll();
                    } else {
                        $clients = [];
                    }
                    
                    if (count($clients) === 0): ?>
                    <tr>
                        <td colspan="<?= ($is_super_admin && $selected_agency_id == 0) ? (($is_super_admin) ? '7' : '8') : (($is_super_admin) ? '6' : '7') ?>" class="empty-state">
                            <i class="fas fa-users-slash"></i>
                            <h4>Aucun client</h4>
                            <p>Commencez par ajouter votre premier client</p>
                            <?php if (!$is_super_admin && $role !== 'mechanic'): ?>
                            <button onclick="toggleNewClientForm()" class="btn-action">
                                <i class="fas fa-plus"></i> Ajouter un client
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php else: 
                    foreach($clients as $client): ?>
                    <tr>
                        <?php if ($is_super_admin && $selected_agency_id == 0): ?>
                        <td><?= htmlspecialchars($client['agency_name'] ?? 'N/A') ?></td>
                        <?php endif; ?>
                        <td>#<?= $client['client_id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($client['first_name'] . ' ' . $client['last_name']) ?></strong><br>
                            <small style="color: #666666;"><?= htmlspecialchars($client['address']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($client['email']) ?></td>
                        <td><?= htmlspecialchars($client['phone']) ?></td>
                        <td><code><?= htmlspecialchars($client['driver_license']) ?></code></td>
                        <td><?= date('d/m/Y', strtotime($client['registration_date'])) ?></td>
                        <?php if (!$is_super_admin && $role !== 'mechanic'): ?>
                        <td>
                            <a href="?section=clients&edit_client=<?= $client['client_id'] ?>" class="btn-icon btn-edit" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="?section=clients&delete_client=<?= $client['client_id'] ?>" 
                               class="btn-icon btn-delete" 
                               title="Supprimer"
                               onclick="return confirm('Supprimer ce client ? Cette action est irréversible.')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; 
                    endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!-- SECTION GESTION DES VOITURES -->
        <!-- ============================================= -->
        <?php if ($section === 'cars'): ?>
        <div class="content-area">
            <div class="section-header">
                <h2><i class="fas fa-car"></i> Gestion des voitures</h2>
                <?php if (!$is_super_admin && in_array($role, ['admin', 'agent'])): ?>
                <a href="?section=cars&new_car=1" class="btn-add">
                    <i class="fas fa-plus"></i> Nouvelle voiture
                </a>
                <?php endif; ?>
            </div>
            
            <!-- Formulaire voiture (caché pour super admin et mécaniciens) -->
            <?php if (!$is_super_admin && $role !== 'mechanic' && (isset($_GET['new_car']) || $edit_car)): ?>
            <div id="car-form" class="form-panel">
                <h3><i class="fas fa-car"></i> <?= $edit_car ? 'Modifier voiture' : 'Nouvelle voiture' ?></h3>
                <form method="POST">
                    <input type="hidden" name="car_id" value="<?= $edit_car['car_id'] ?? '' ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Marque</label>
                            <input type="text" name="brand" class="form-control" 
                                   value="<?= $edit_car['brand'] ?? '' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Modèle</label>
                            <input type="text" name="model" class="form-control" 
                                   value="<?= $edit_car['model'] ?? '' ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Année</label>
                            <input type="number" name="year" class="form-control" 
                                   value="<?= $edit_car['year'] ?? date('Y') ?>" min="2000" max="2024" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Plaque d'immatriculation</label>
                            <input type="text" name="license_plate" class="form-control" 
                                   value="<?= $edit_car['license_plate'] ?? '' ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Couleur</label>
                            <input type="text" name="color" class="form-control" 
                                   value="<?= $edit_car['color'] ?? '' ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Kilométrage</label>
                            <input type="number" name="mileage" class="form-control" 
                                   value="<?= $edit_car['mileage'] ?? '0' ?>" min="0">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Prix journalier (€)</label>
                            <input type="number" step="0.01" id="daily_price" name="daily_price" class="form-control" 
                                   value="<?= $edit_car['daily_price'] ?? '0' ?>" min="0" required
                                   oninput="updateCurrency(this, 'price_dzd', true)">
                        </div>
                        
                        <div class="form-group">
                            <label>Prix journalier (DZD)</label>
                            <input type="number" id="price_dzd" class="form-control" 
                                   value="<?= isset($edit_car['daily_price']) ? $edit_car['daily_price'] * 240 : '' ?>"
                                   oninput="updateCurrency(this, 'daily_price', false)">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Statut</label>
                            <select name="status" class="form-control" required>
                                <option value="available" <?= ($edit_car['status'] ?? 'available') == 'available' ? 'selected' : '' ?>>Disponible</option>
                                <option value="rented" <?= ($edit_car['status'] ?? '') == 'rented' ? 'selected' : '' ?>>Louée</option>
                                <option value="maintenance" <?= ($edit_car['status'] ?? '') == 'maintenance' ? 'selected' : '' ?>>En maintenance</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="save_car" class="btn-save">
                            <i class="fas fa-save"></i> <?= $edit_car ? 'Modifier' : 'Ajouter' ?>
                        </button>
                        <a href="?section=cars" class="btn-cancel">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                    </div>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Liste des voitures -->
            <div style="margin-top: 30px;">
                <div class="section-header" style="margin-bottom: 20px; padding-bottom: 15px;">
                    <h3><i class="fas fa-list"></i> Liste des voitures</h3>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
                    <?php 
                    if ($is_super_admin) {
                        $agency_condition = ($selected_agency_id > 0) ? "WHERE c.agency_id = $selected_agency_id" : "";
                        $query = "
                            SELECT c.*, a.name as agency_name 
                            FROM cars c 
                            LEFT JOIN agencies a ON c.agency_id = a.agency_id 
                            $agency_condition
                            ORDER BY c.status, c.brand, c.model
                        ";
                        $cars = $pdo->query($query)->fetchAll();
                    } else if ($role !== 'mechanic') {
                        $stmt = $pdo->prepare("SELECT * FROM cars WHERE agency_id = ? ORDER BY status, brand, model");
                        $stmt->execute([$current_agency_id]);
                        $cars = $stmt->fetchAll();
                    } else {
                        $cars = [];
                    }
                    
                    if (count($cars) === 0): ?>
                    <div class="empty-state" style="grid-column: 1/-1;">
                        <i class="fas fa-car-crash"></i>
                        <h4>Aucune voiture</h4>
                        <p>Commencez par ajouter votre première voiture à la flotte</p>
                        <?php if (!$is_super_admin && $role !== 'mechanic'): ?>
                        <a href="?section=cars&new_car=1" class="btn-action">
                            <i class="fas fa-plus"></i> Ajouter une voiture
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php else: 
                    foreach($cars as $car): ?>
                    <div class="card">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                            <div>
                                <h4 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 5px;">
                                    <?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?>
                                </h4>
                                <p style="color: #666666; font-size: 0.9rem;">
                                    <?= $car['year'] ?> • <?= number_format($car['mileage']) ?> km • <?= $car['color'] ?>
                                </p>
                                <?php if ($is_super_admin && $selected_agency_id == 0): ?>
                                <p style="color: #666666; font-size: 0.8rem; margin-top: 5px;">
                                    <i class="fas fa-building"></i> <?= htmlspecialchars($car['agency_name'] ?? 'N/A') ?>
                                </p>
                                <?php endif; ?>
                            </div>
                            <div style="text-align: right;">
                                <span class="badge <?= 
                                    $car['status'] == 'available' ? 'badge-success' : 
                                    ($car['status'] == 'rented' ? 'badge-warning' : 'badge-danger') 
                                ?>">
                                    <?= $car['status'] == 'available' ? 'Disponible' : 
                                       ($car['status'] == 'rented' ? 'Louée' : 'Maintenance') ?>
                                </span>
                                <div style="font-size: 1.3rem; font-weight: 900; color: var(--primary); margin-top: 5px;">
                                    <?= number_format($car['daily_price'], 0) ?> €
                                </div>
                                <div style="font-size: 0.8rem; color: #666666;">/ jour</div>
                            </div>
                        </div>
                        
                        <div style="border-top: 1px solid #e2e8f0; padding-top: 15px;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div style="font-size: 0.9rem; color: #666666;">
                                    <i class="fas fa-id-card"></i> <?= $car['license_plate'] ?>
                                </div>
                                <?php if (!$is_super_admin && in_array($role, ['admin', 'agent'])): ?>
                                <div style="display: flex; gap: 8px;">
                                    <a href="?section=cars&edit_car=<?= $car['car_id'] ?>" class="btn-icon btn-edit" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($role === 'admin'): ?>
                                    <a href="?section=cars&delete_car=<?= $car['car_id'] ?>" 
                                       class="btn-icon btn-delete" 
                                       title="Supprimer"
                                       onclick="return confirm('Supprimer cette voiture ? Cette action est irréversible.')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; 
                    endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!-- SECTION GESTION DES LOCATIONS -->
        <!-- ============================================= -->
        <?php if ($section === 'rentals' && !$is_super_admin && $role !== 'mechanic'): ?>
        <div class="content-area">
            <div class="section-header">
                <h2><i class="fas fa-calendar-check"></i> Gestion des locations</h2>
                <a href="?section=rentals&new_rental=1" class="btn-add">
                    <i class="fas fa-plus"></i> Nouvelle location
                </a>
            </div>
            
            <!-- Formulaire de location -->
            <?php if (isset($_GET['new_rental']) || $edit_rental): ?>
            <div id="rental-form" class="form-panel">
                <h3><i class="fas fa-calendar-plus"></i> <?= $edit_rental ? 'Modifier location' : 'Nouvelle location' ?></h3>
                <form method="POST">
                    <input type="hidden" name="rental_id" value="<?= $edit_rental['rental_id'] ?? '' ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Client</label>
                            <select name="client_id" class="form-control" required>
                                <option value="">Sélectionner un client...</option>
                                <?php 
                                $stmt = $pdo->prepare("SELECT * FROM clients WHERE agency_id = ? ORDER BY last_name, first_name");
                                $stmt->execute([$current_agency_id]);
                                $clients = $stmt->fetchAll();
                                foreach($clients as $client): ?>
                                <option value="<?= $client['client_id'] ?>" 
                                    <?= ($edit_rental['client_id'] ?? '') == $client['client_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($client['last_name'] . ' ' . $client['first_name']) ?> 
                                    (<?= htmlspecialchars($client['driver_license']) ?>)
                                                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Voiture</label>
                            <select name="car_id" id="car_id" class="form-control" required onchange="updateCarPriceForRental()">
                                <option value="">Sélectionner une voiture...</option>
                                <?php 
                                $car_condition = $edit_rental ? "OR car_id = " . ($edit_rental['car_id'] ?? 0) : "";
                                $stmt = $pdo->prepare("SELECT * FROM cars WHERE (status = 'available' $car_condition) AND agency_id = ? ORDER BY brand, model");
                                $stmt->execute([$current_agency_id]);
                                $available_cars = $stmt->fetchAll();
                                foreach($available_cars as $car): ?>
                                <option value="<?= $car['car_id'] ?>" 
                                    data-price="<?= $car['daily_price'] ?>"
                                    <?= ($edit_rental['car_id'] ?? '') == $car['car_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?> 
                                    - <?= number_format($car['daily_price'], 2) ?> €/jour
                                    <?= $car['status'] == 'available' ? '' : '(actuellement louée)' ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Date de début</label>
                            <input type="date" name="start_date" id="start_date" class="form-control" 
                                   value="<?= $edit_rental['start_date'] ?? date('Y-m-d') ?>" 
                                   min="<?= date('Y-m-d') ?>" required
                                   onchange="calculateRentalDays()">
                        </div>
                        
                        <div class="form-group">
                            <label>Date de fin</label>
                            <input type="date" name="end_date" id="end_date" class="form-control" 
                                   value="<?= $edit_rental['end_date'] ?? date('Y-m-d', strtotime('+3 days')) ?>" 
                                   min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required
                                   onchange="calculateRentalDays()">
                        </div>
                    </div>
                    
                   <?php if ($edit_rental): ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Statut</label>
                            <select name="status" class="form-control">
                                <option value="active" <?= $edit_rental['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="completed" <?= $edit_rental['status'] == 'completed' ? 'selected' : '' ?>>Terminée</option>
                                <option value="cancelled" <?= $edit_rental['status'] == 'cancelled' ? 'selected' : '' ?>>Annulée</option>
                            </select>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group" style="grid-column: 1/-1;">
                            <label>Notes (optionnel)</label>
                            <textarea name="notes" class="form-control" rows="3" 
                                      placeholder="Informations complémentaires..."><?= $edit_rental['notes'] ?? '' ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Résumé de la location -->
                    <div class="rental-summary">
                        <h4><i class="fas fa-calculator"></i> Résumé de la location</h4>
                        <div class="summary-details">
                            <div class="summary-item">
                                <span>Prix journalier :</span>
                                <span id="daily_price_display">0.00 €</span>
                            </div>
                            <div class="summary-item">
                                <span>Nombre de jours :</span>
                                <span id="rental_days">0</span>
                            </div>
                            <div class="summary-item">
                                <span>Total location :</span>
                                <span id="rental_total" style="font-weight: bold; color: var(--primary);">0.00 €</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="save_rental" class="btn-save">
                            <i class="fas fa-check-circle"></i> <?= $edit_rental ? 'Mettre à jour' : 'Confirmer la location' ?>
                        </button>
                        <a href="?section=rentals" class="btn-cancel">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                    </div>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Liste des locations -->
            <div style="margin-top: 30px;">
                <div class="section-header" style="margin-bottom: 20px; padding-bottom: 15px;">
                    <h3><i class="fas fa-history"></i> Historique des locations</h3>
                    <div style="display: flex; gap: 10px;">
                        <a href="?section=rentals&status=active" class="btn-action" style="padding: 8px 15px; font-size: 0.9rem;">Actives</a>
                        <a href="?section=rentals&status=completed" class="btn-action" style="padding: 8px 15px; font-size: 0.9rem;">Terminées</a>
                        <a href="?section=rentals" class="btn-action" style="padding: 8px 15px; font-size: 0.9rem;">Toutes</a>
                    </div>
                </div>
                
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Réf.</th>
                            <th>Client</th>
                            <th>Voiture</th>
                            <th>Période</th>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Créée le</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $status_filter = $_GET['status'] ?? '';
                        $status_condition = $status_filter ? "AND r.status = '$status_filter'" : "";
                        $where = "WHERE r.agency_id = ? $status_condition";
                        
                        $stmt = $pdo->prepare("
                            SELECT r.*, c.first_name, c.last_name, ca.brand, ca.model, ca.car_id as car_id_num
                            FROM rentals r 
                            JOIN clients c ON r.client_id = c.client_id 
                            JOIN cars ca ON r.car_id = ca.car_id 
                            $where
                            ORDER BY r.start_date DESC
                        ");
                        $stmt->execute([$current_agency_id]);
                        $rentals = $stmt->fetchAll();
                        
                        if (count($rentals) === 0): ?>
                        <tr>
                            <td colspan="8" class="empty-state">
                                <i class="fas fa-calendar-times"></i>
                                <h4>Aucune location <?= $status_filter ? ucfirst($status_filter) : '' ?></h4>
                                <p><?= $status_filter ? 'Aucune location ' . $status_filter : 'Commencez par créer votre première location' ?></p>
                                <a href="?section=rentals&new_rental=1" class="btn-action">
                                    <i class="fas fa-plus"></i> Créer une location
                                </a>
                            </td>
                        </tr>
                        <?php else: 
                        foreach($rentals as $rental): ?>
                        <tr>
                            <td>#<?= str_pad($rental['rental_id'], 4, '0', STR_PAD_LEFT) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($rental['first_name'] . ' ' . $rental['last_name']) ?></strong>
                            </td>
                            <td><?= htmlspecialchars($rental['brand'] . ' ' . $rental['model']) ?></td>
                            <td>
                                <div style="font-weight: 500;"><?= date('d/m', strtotime($rental['start_date'])) ?> au <?= date('d/m', strtotime($rental['end_date'])) ?></div>
                                <div style="font-size: 0.8rem; color: #666666;">
                                    <?= (strtotime($rental['end_date']) - strtotime($rental['start_date'])) / (60*60*24) + 1 ?> jours
                                </div>
                            </td>
                            <td style="font-weight: bold; color: var(--primary);">
                                <?= number_format($rental['total_price'], 2) ?> €
                            </td>
                            <td>
                                <span class="badge <?= 
                                    $rental['status'] == 'active' ? 'badge-success' : 
                                    ($rental['status'] == 'completed' ? 'badge-info' : 'badge-danger') 
                                ?>">
                                    <?= $rental['status'] == 'active' ? 'En cours' : 
                                       ($rental['status'] == 'completed' ? 'Terminée' : 'Annulée') ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($rental['created_at'])) ?></td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <a href="?section=rentals&edit_rental=<?= $rental['rental_id'] ?>" class="btn-icon btn-edit" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($rental['status'] == 'active'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="rental_id" value="<?= $rental['rental_id'] ?>">
                                        <input type="hidden" name="car_id" value="<?= $rental['car_id_num'] ?>">
                                        <button type="submit" name="complete_rental" class="btn-icon btn-complete" title="Terminer la location" onclick="return confirm('Marquer cette location comme terminée ? La voiture sera remise en disponibilité.')">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                    <a href="?section=rentals&delete_rental=<?= $rental['rental_id'] ?>" 
                                       class="btn-icon btn-delete" 
                                       title="Supprimer"
                                       onclick="return confirm('Supprimer cette location ? Cette action est irréversible.')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; 
                        endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!-- SECTION GESTION DES PAIEMENTS -->
        <!-- ============================================= -->
        <?php if ($section === 'payments' && !$is_super_admin && $role !== 'mechanic'): ?>
        <div class="content-area">
            <div class="section-header">
                <h2><i class="fas fa-euro-sign"></i> Gestion des paiements</h2>
                <button onclick="toggleForm('payment-form')" class="btn-add">
                    <i class="fas fa-plus"></i> Nouveau paiement
                </button>
            </div>
            
            <!-- Formulaire de paiement -->
            <div id="payment-form" class="form-panel" style="display: none;">
                <h3><i class="fas fa-money-check-alt"></i> Enregistrer un paiement</h3>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Location</label>
                            <select name="rental_id" class="form-control" required>
                                <option value="">Sélectionner une location...</option>
                                <?php 
                                $stmt = $pdo->prepare("
                                    SELECT r.*, c.first_name, c.last_name, ca.brand, ca.model 
                                    FROM rentals r 
                                    JOIN clients c ON r.client_id = c.client_id 
                                    JOIN cars ca ON r.car_id = ca.car_id 
                                    WHERE r.agency_id = ?
                                    ORDER BY r.start_date DESC
                                ");
                                $stmt->execute([$current_agency_id]);
                                $active_rentals = $stmt->fetchAll();
                                foreach($active_rentals as $rental): ?>
                                <option value="<?= $rental['rental_id'] ?>">
                                    #<?= $rental['rental_id'] ?> - <?= htmlspecialchars($rental['last_name'] . ' ' . $rental['first_name']) ?> 
                                    (<?= $rental['brand'] ?> <?= $rental['model'] ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Montant (€)</label>
                            <input type="number" step="0.01" id="pay_amount_eur" name="amount" class="form-control" 
                                   required oninput="updateCurrency(this, 'pay_amount_dzd', true)">
                        </div>
                        
                        <div class="form-group">
                            <label>Montant (DZD)</label>
                            <input type="number" id="pay_amount_dzd" class="form-control" 
                                   oninput="updateCurrency(this, 'pay_amount_eur', false)">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Type de paiement</label>
                            <select name="payment_type" class="form-control" required>
                                <option value="paiement">Paiement location</option>
                                <option value="caution">Caution</option>
                                <option value="remboursement">Remboursement caution</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Moyen de paiement</label>
                            <select name="payment_method" class="form-control" required>
                                <option value="especes">Espèces</option>
                                <option value="carte">Carte bancaire</option>
                                <option value="virement">Virement</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group" style="grid-column: 1/-1;">
                            <label>Note (optionnel)</label>
                            <input type="text" name="note" class="form-control" 
                                   placeholder="Ex: Acompte 30%, Caution rendue...">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="save_payment" class="btn-save">
                            <i class="fas fa-check-circle"></i> Enregistrer le paiement
                        </button>
                        <button type="button" onclick="toggleForm('payment-form')" class="btn-cancel">
                            <i class="fas fa-times"></i> Annuler
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Tableau des paiements -->
            <div style="margin-top: 30px;">
                <div class="section-header" style="margin-bottom: 20px; padding-bottom: 15px;">
                    <h3><i class="fas fa-history"></i> Historique des paiements</h3>
                </div>
                
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Location</th>
                            <th>Type</th>
                            <th>Montant (€)</th>
                            <th>Montant (DZD)</th>
                            <th>Moyen</th>
                            <th>Note</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $stmt = $pdo->prepare("
                            SELECT p.*, r.rental_id, c.first_name, c.last_name, ca.brand 
                            FROM payments p 
                            JOIN rentals r ON p.rental_id = r.rental_id 
                            JOIN clients c ON r.client_id = c.client_id 
                            JOIN cars ca ON r.car_id = ca.car_id 
                            WHERE p.agency_id = ?
                            ORDER BY p.payment_date DESC
                            LIMIT 50
                        ");
                        $stmt->execute([$current_agency_id]);
                        $payments = $stmt->fetchAll();
                        
                        if (count($payments) === 0): ?>
                        <tr>
                            <td colspan="8" class="empty-state">
                                <i class="fas fa-money-bill-wave"></i>
                                <h4>Aucun paiement</h4>
                                <p>Commencez par enregistrer votre premier paiement</p>
                                <button onclick="toggleForm('payment-form')" class="btn-action">
                                    <i class="fas fa-plus"></i> Ajouter un paiement
                                </button>
                            </td>
                        </tr>
                        <?php else: 
                        foreach($payments as $payment): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($payment['payment_date'])) ?></td>
                            <td>
                                #<?= $payment['rental_id'] ?><br>
                                <small style="color: #666666;"><?= htmlspecialchars($payment['last_name'] . ' ' . $payment['first_name']) ?></small>
                            </td>
                            <td>
                                <span class="badge <?= 
                                    $payment['payment_type'] == 'paiement' ? 'badge-success' : 
                                    ($payment['payment_type'] == 'caution' ? 'badge-warning' : 'badge-info') 
                                ?>">
                                    <?= ucfirst($payment['payment_type']) ?>
                                </span>
                            </td>
                            <td style="font-weight: bold; <?= $payment['payment_type'] == 'remboursement' ? 'color: var(--danger);' : 'color: var(--success);' ?>">
                                <?= $payment['payment_type'] == 'remboursement' ? '-' : '' ?><?= number_format($payment['amount'], 2) ?> €
                            </td>
                            <td style="color: #666666;">
                                <?= number_format($payment['amount'] * 240, 0) ?> DA
                            </td>
                            <td><?= ucfirst($payment['payment_method']) ?></td>
                            <td><?= htmlspecialchars($payment['note']) ?></td>
                            <td>
                                <a href="?section=payments&delete_payment=<?= $payment['payment_id'] ?>" 
                                   class="btn-icon btn-delete" 
                                   title="Supprimer"
                                   onclick="return confirm('Supprimer ce paiement ? Cette action est irréversible.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; 
                        endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Statistiques des paiements -->
            <div class="stats-grid" style="margin-top: 40px;">
                <?php 
                $stmt = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE payment_type = 'paiement' AND agency_id = ?");
                $stmt->execute([$current_agency_id]);
                $total_payments = $stmt->fetchColumn() ?: 0;
                
                $stmt = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE payment_type = 'caution' AND agency_id = ?");
                $stmt->execute([$current_agency_id]);
                $total_deposits = $stmt->fetchColumn() ?: 0;
                
                $stmt = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE payment_type = 'remboursement' AND agency_id = ?");
                $stmt->execute([$current_agency_id]);
                $total_refunds = $stmt->fetchColumn() ?: 0;
                
                $net_revenue = $total_payments - $total_refunds;
                ?>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-euro-sign"></i>
                    </div>
                    <div class="stat-value"><?= number_format($net_revenue, 0) ?> €</div>
                    <div class="stat-label">Revenu net</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="stat-value"><?= number_format($total_payments, 0) ?> €</div>
                    <div class="stat-label">Paiements reçus</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="stat-value"><?= number_format($total_deposits, 0) ?> €</div>
                    <div class="stat-label">Cautions actives</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-value"><?= number_format($total_refunds, 0) ?> €</div>
                    <div class="stat-label">Remboursements</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!-- SECTION GESTION DE L'ÉQUIPE -->
        <!-- ============================================= -->
        <?php if ($section === 'staff'): ?>
        <div class="content-area">
            <div class="section-header">
                <h2><i class="fas fa-user-tie"></i> Gestion de l'équipe</h2>
                <?php if (($role === 'admin' && !$is_super_admin && $role !== 'mechanic') || ($is_super_admin && $section === 'staff')): ?>
                <a href="?section=staff&new_staff=1" class="btn-add">
                    <i class="fas fa-plus"></i> Nouveau membre
                </a>
                <?php endif; ?>
            </div>
            
            <!-- Formulaire staff -->
            <?php if ((isset($_GET['new_staff']) || $edit_staff) && (($role === 'admin' && !$is_super_admin && $role !== 'mechanic') || $is_super_admin)): ?>
            <div class="form-panel">
                <h3><i class="fas fa-user-edit"></i> <?= $edit_staff ? 'Modifier membre' : 'Nouveau membre' ?></h3>
                <form method="POST">
                    <input type="hidden" name="staff_id" value="<?= $edit_staff['staff_id'] ?? '' ?>">
                    <?php if ($edit_staff): ?>
                    <input type="hidden" name="old_password_hash" value="<?= $edit_staff['password_hash'] ?? '' ?>">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Prénom</label>
                            <input type="text" name="first_name" class="form-control" 
                                   value="<?= $edit_staff['first_name'] ?? '' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Nom</label>
                            <input type="text" name="last_name" class="form-control" 
                                   value="<?= $edit_staff['last_name'] ?? '' ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= $edit_staff['email'] ?? '' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Téléphone</label>
                            <input type="tel" name="phone" class="form-control" 
                                   value="<?= $edit_staff['phone'] ?? '' ?>">
                        </div>
                    </div>
                    
                    <?php if ($is_super_admin): ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Agence</label>
                            <select name="agency_id" class="form-control">
                                <option value="NULL">Super Administrateur (aucune agence)</option>
                                <?php 
                                $agencies = $pdo->query("SELECT * FROM agencies WHERE status = 'active' ORDER BY name")->fetchAll();
                                foreach($agencies as $agency): ?>
                                <option value="<?= $agency['agency_id'] ?>" <?= ($edit_staff['agency_id'] ?? '') == $agency['agency_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($agency['name']) ?> - <?= $agency['city'] ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Rôle</label>
                            <select name="role" class="form-control" required>
                                <?php if ($is_super_admin): ?>
                                <option value="super_admin" <?= ($edit_staff['role'] ?? '') == 'super_admin' ? 'selected' : '' ?>>Super Administrateur</option>
                                <?php endif; ?>
                                <option value="admin" <?= ($edit_staff['role'] ?? '') == 'admin' ? 'selected' : '' ?>>Administrateur</option>
                                <option value="agent" <?= ($edit_staff['role'] ?? '') == 'agent' ? 'selected' : '' ?>>Agent de location</option>
                                <option value="mechanic" <?= ($edit_staff['role'] ?? '') == 'mechanic' ? 'selected' : '' ?>>Mécanicien</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Mot de passe</label>
                            <input type="password" name="password" class="form-control" 
                                   <?= $edit_staff ? '' : 'required' ?>
                                   placeholder="<?= $edit_staff ? 'Laisser vide pour conserver' : 'Nouveau mot de passe' ?>">
                            <small style="color: #666666; margin-top: 5px; display: block;">
                                <?= $edit_staff ? 'Laisser vide pour conserver le mot de passe actuel' : 'Minimum 6 caractères' ?>
                            </small>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="save_staff" class="btn-save">
                            <i class="fas fa-save"></i> <?= $edit_staff ? 'Modifier' : 'Ajouter' ?>
                        </button>
                        <a href="?section=staff" class="btn-cancel">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                    </div>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Liste des membres -->
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-top: 30px;">
                <?php 
                if ($is_super_admin) {
                    $agency_condition_staff = ($selected_agency_id > 0) ? "WHERE agency_id = $selected_agency_id OR (agency_id IS NULL AND role = 'super_admin')" : "";
                    $query = "SELECT * FROM staff $agency_condition_staff ORDER BY role, last_name";
                    $staff_list = $pdo->query($query)->fetchAll();
                } else if ($role !== 'mechanic') {
                    $stmt = $pdo->prepare("SELECT * FROM staff WHERE agency_id = ? ORDER BY role, last_name");
                    $stmt->execute([$current_agency_id]);
                    $staff_list = $stmt->fetchAll();
                } else {
                    $staff_list = [];
                }
                
                foreach($staff_list as $member): ?>
                <div class="card" style="text-align: center; padding: 20px 15px;">
                    <div style="margin-bottom: 15px;">
                        <div style="width: 80px; height: 80px; border-radius: 50%; background: var(--primary); display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; color: white; font-size: 1.5rem; font-weight: bold;">
                            <?= strtoupper(substr($member['first_name'], 0, 1) . substr($member['last_name'], 0, 1)) ?>
                        </div>
                        <h4 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 5px;">
                            <?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?>
                        </h4>
                        <span class="badge <?= 
                            $member['role'] == 'super_admin' ? 'badge-danger' :
                            ($member['role'] == 'admin' ? 'badge-danger' : 
                            ($member['role'] == 'agent' ? 'badge-success' : 'badge-warning')) 
                        ?>" style="margin-bottom: 15px;">
                            <?= $member['role'] == 'super_admin' ? 'Super Admin' : 
                               ($member['role'] == 'admin' ? 'Administrateur' : 
                               ($member['role'] == 'agent' ? 'Agent' : 'Mécanicien')) ?>
                        </span>
                        <?php if ($is_super_admin && $selected_agency_id == 0 && $member['agency_id']): ?>
                        <p style="color: #666666; font-size: 0.8rem; margin-top: 5px;">
                            <?php 
                            $stmt = $pdo->prepare("SELECT name FROM agencies WHERE agency_id = ?");
                            $stmt->execute([$member['agency_id']]);
                            $agency = $stmt->fetch();
                            echo htmlspecialchars($agency['name'] ?? 'N/A');
                            ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <p style="margin-bottom: 8px; color: #666666; font-size: 0.9rem;">
                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($member['email']) ?>
                        </p>
                        <?php if ($member['phone']): ?>
                        <p style="color: #666666; font-size: 0.9rem;">
                            <i class="fas fa-phone"></i> <?= htmlspecialchars($member['phone']) ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <?php if ((($role === 'admin' && !$is_super_admin && $role !== 'mechanic') || $member['staff_id'] == $_SESSION['staff_id'] || $is_super_admin) && (($role === 'admin' && !$is_super_admin) || $is_super_admin)): ?>
                        <a href="?section=staff&edit_staff=<?= $member['staff_id'] ?>" class="btn-icon btn-edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <?php endif; ?>
                        <?php if ((($role === 'admin' && !$is_super_admin && $role !== 'mechanic') || $is_super_admin) && $member['staff_id'] != $_SESSION['staff_id']): ?>
                        <a href="?section=staff&delete_staff=<?= $member['staff_id'] ?>" 
                           class="btn-icon btn-delete"
                           onclick="return confirm('Supprimer ce membre ? Cette action est irréversible.')">
                            <i class="fas fa-trash"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ============================================= -->
        <!-- SECTION MAINTENANCE -->
        <!-- ============================================= -->
        <?php if ($section === 'maintenance' && !$is_super_admin): ?>
        <div class="content-area">
            <div class="section-header">
                <h2><i class="fas fa-tools"></i> Atelier de maintenance</h2>
                <?php if (in_array($role, ['admin', 'agent', 'mechanic'])): ?>
                <button onclick="toggleForm('maintenance-form')" class="btn-add">
                    <i class="fas fa-plus"></i> Nouvelle maintenance
                </button>
                <?php endif; ?>
            </div>
            
            <!-- Formulaire maintenance -->
            <div id="maintenance-form" class="form-panel" style="display: none;">
                <h3><i class="fas fa-wrench"></i> Envoyer une voiture en maintenance</h3>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Voiture</label>
                            <select name="car_id" class="form-control" required>
                                <option value="">Sélectionner une voiture...</option>
                                <?php 
                                $stmt = $pdo->prepare("SELECT * FROM cars WHERE status != 'maintenance' AND agency_id = ? ORDER BY brand, model");
                                $stmt->execute([$current_agency_id]);
                                $available_cars = $stmt->fetchAll();
                                foreach($available_cars as $car): ?>
                                <option value="<?= $car['car_id'] ?>">
                                    <?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?> 
                                    (<?= $car['license_plate'] ?>) - <?= $car['status'] ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group" style="grid-column: 1/-1;">
                            <label>Description du problème</label>
                            <textarea name="description" class="form-control" rows="4" required 
                                      placeholder="Décrivez le problème rencontré..."></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="add_maintenance" class="btn-save">
                            <i class="fas fa-tools"></i> Envoyer en maintenance
                        </button>
                        <button type="button" onclick="toggleForm('maintenance-form')" class="btn-cancel">
                            <i class="fas fa-times"></i> Annuler
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Formulaire d'édition de maintenance pour mécanicien -->
            <?php if ($edit_maintenance && $role === 'mechanic'): ?>
            <div class="form-panel">
                <h3><i class="fas fa-edit"></i> Modifier les détails de la maintenance</h3>
                <form method="POST">
                    <input type="hidden" name="maintenance_id" value="<?= $edit_maintenance['maintenance_id'] ?>">
                    
                    <div class="form-row">
                        <div class="form-group" style="grid-column: 1/-1;">
                            <label>Description détaillée</label>
                            <textarea name="description" class="form-control" rows="4" required><?= htmlspecialchars($edit_maintenance['description']) ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Coût de la maintenance (€)</label>
                            <input type="number" step="0.01" name="cost" class="form-control" 
                                   value="<?= $edit_maintenance['cost'] ?? '0' ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group" style="grid-column: 1/-1;">
                            <label>Notes du mécanicien</label>
                            <textarea name="mechanic_notes" class="form-control" rows="3" 
                                      placeholder="Détails techniques, pièces changées..."><?= htmlspecialchars($edit_maintenance['mechanic_notes'] ?? '') ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_maintenance" class="btn-save">
                            <i class="fas fa-save"></i> Mettre à jour
                        </button>
                        <a href="?section=maintenance" class="btn-cancel">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                    </div>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Voitures en maintenance -->
            <div style="margin-top: 30px;">
                <div class="section-header" style="margin-bottom: 20px; padding-bottom: 15px;">
                    <h3><i class="fas fa-car-crash"></i> Voitures en maintenance</h3>
                </div>
                
                <?php 
                $stmt = $pdo->prepare("
                    SELECT c.*, m.description, m.start_date, m.maintenance_id, m.cost, m.mechanic_notes, m.status as maintenance_status
                    FROM cars c 
                    LEFT JOIN maintenance m ON c.car_id = m.car_id AND m.status = 'in_progress' 
                    WHERE c.status = 'maintenance' AND c.agency_id = ?
                    ORDER BY m.start_date DESC
                ");
                $stmt->execute([$current_agency_id]);
                $maintenance_cars = $stmt->fetchAll();
                
                if (count($maintenance_cars) === 0): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <h4>Aucune voiture en maintenance</h4>
                    <p>Toutes les voitures sont opérationnelles</p>
                </div>
                <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
                    <?php foreach($maintenance_cars as $car): ?>
                    <div class="card" style="border: 1px solid #fef3c7; background: #fffbeb;">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                            <div>
                                <h4 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 5px;">
                                    <?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?>
                                </h4>
                                <p style="color: #666666; font-size: 0.9rem;">
                                    <?= $car['license_plate'] ?> • <?= number_format($car['mileage']) ?> km
                                </p>
                            </div>
                            <span class="badge badge-warning">En maintenance</span>
                        </div>
                        
                        <div style="margin-bottom: 20px; padding: 15px; background: white; border-radius: 6px;">
                            <p style="color: #333333; margin-bottom: 10px; font-size: 0.9rem;">
                                <strong>Problème :</strong><br>
                                <?= htmlspecialchars($car['description'] ?? 'Non spécifié') ?>
                            </p>
                            
                            <?php if ($car['cost'] > 0): ?>
                            <p style="color: #333333; margin-bottom: 10px; font-size: 0.9rem;">
                                <strong>Coût estimé :</strong><br>
                                <?= number_format($car['cost'], 2) ?> €
                            </p>
                            <?php endif; ?>
                            
                            <?php if ($car['mechanic_notes']): ?>
                            <p style="color: #333333; margin-bottom: 10px; font-size: 0.9rem;">
                                <strong>Notes du mécanicien :</strong><br>
                                <?= htmlspecialchars($car['mechanic_notes']) ?>
                            </p>
                            <?php endif; ?>
                            
                            <p style="color: #666666; font-size: 0.85rem;">
                                <i class="fas fa-calendar"></i> Entrée le : <?= date('d/m/Y', strtotime($car['start_date'])) ?>
                            </p>
                        </div>
                        
                        <div style="display: flex; gap: 10px;">
                            <?php if ($role === 'mechanic'): ?>
                            <a href="?section=maintenance&edit_maintenance=<?= $car['maintenance_id'] ?>" class="btn-action" style="flex: 1; text-align: center;">
                                <i class="fas fa-edit"></i> Modifier détails
                            </a>
                            <?php endif; ?>
                            
                            <form method="POST" style="flex: 1;">
                                <input type="hidden" name="maintenance_id" value="<?= $car['maintenance_id'] ?>">
                                <input type="hidden" name="car_id" value="<?= $car['car_id'] ?>">
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label>Coût final (€)</label>
                                    <input type="number" step="0.01" name="cost" class="form-control" 
                                           value="<?= $car['cost'] ?? '0' ?>" required>
                                </div>
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label>Notes techniques</label>
                                    <textarea name="mechanic_notes" class="form-control" rows="2" 
                                              placeholder="Détails des réparations..."><?= htmlspecialchars($car['mechanic_notes'] ?? '') ?></textarea>
                                </div>
                                <button type="submit" name="finish_maintenance" class="btn-save" style="width: 100%;">
                                    <i class="fas fa-check"></i> Terminer la maintenance
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Historique des maintenances -->
            <div style="margin-top: 40px;">
                <div class="section-header" style="margin-bottom: 20px; padding-bottom: 15px;">
                    <h3><i class="fas fa-history"></i> Historique des maintenances</h3>
                </div>
                
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Voiture</th>
                            <th>Problème</th>
                            <th>Date début</th>
                            <th>Date fin</th>
                            <th>Coût</th>
                            <th>Statut</th>
                            <?php if ($role === 'mechanic'): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $stmt = $pdo->prepare("
                            SELECT m.*, c.brand, c.model, c.license_plate 
                            FROM maintenance m 
                            JOIN cars c ON m.car_id = c.car_id 
                            WHERE m.agency_id = ?
                            ORDER BY m.end_date DESC, m.start_date DESC 
                            LIMIT 20
                        ");
                        $stmt->execute([$current_agency_id]);
                        $maintenance_history = $stmt->fetchAll();
                        
                        if (count($maintenance_history) === 0): ?>
                        <tr>
                            <td colspan="<?= $role === 'mechanic' ? '7' : '6' ?>" class="empty-state">
                                <i class="fas fa-history"></i>
                                <h4>Aucun historique</h4>
                                <p>Aucune maintenance enregistrée pour le moment</p>
                            </td>
                        </tr>
                        <?php else: 
                        foreach($maintenance_history as $maintenance): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($maintenance['brand'] . ' ' . $maintenance['model']) ?></strong><br>
                                <small style="color: #666666;"><?= $maintenance['license_plate'] ?></small>
                            </td>
                            <td><?= htmlspecialchars($maintenance['description']) ?></td>
                            <td><?= date('d/m/Y', strtotime($maintenance['start_date'])) ?></td>
                            <td>
                                <?= $maintenance['end_date'] ? date('d/m/Y', strtotime($maintenance['end_date'])) : 'En cours' ?>
                            </td>
                            <td style="font-weight: bold; color: var(--primary);">
                                <?= number_format($maintenance['cost'], 2) ?> €
                            </td>
                            <td>
                                <span class="badge <?= $maintenance['status'] == 'completed' ? 'badge-success' : 'badge-warning' ?>">
                                    <?= $maintenance['status'] == 'completed' ? 'Terminée' : 'En cours' ?>
                                </span>
                            </td>
                            <?php if ($role === 'mechanic' && $maintenance['status'] == 'in_progress'): ?>
                            <td>
                                <a href="?section=maintenance&edit_maintenance=<?= $maintenance['maintenance_id'] ?>" class="btn-icon btn-edit" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                            <?php elseif ($role === 'mechanic'): ?>
                            <td>-</td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; 
                        endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </main>
</div>
<?php endif; ?>

</body>
</html>