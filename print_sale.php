<?php
session_start();
require_once 'includes/functions.php';

// Vérifier l'authentification - Temporarily disabled for navigation testing
// if (!isset($_SESSION['user_id'])) {
//     header('Location: login.php');
//     exit();
// }

$sale_id = (int)($_GET['id'] ?? 0);

if (!$sale_id) {
    die('ID de vente invalide');
}

// Récupérer les détails de la vente
$sql = "SELECT v.*, u.nom as utilisateur_nom 
        FROM ventes v 
        LEFT JOIN utilisateurs u ON v.utilisateur_id = u.id 
        WHERE v.id = ?";
$sale = fetchOne($sql, [$sale_id]);

if (!$sale) {
    die('Vente non trouvée');
}

// Récupérer les détails des produits
$sql = "SELECT vd.*, p.nom as produit_nom, p.code_barres 
        FROM ventes_details vd 
        JOIN produits p ON vd.produit_id = p.id 
        WHERE vd.vente_id = ?";
$saleDetails = fetchAll($sql, [$sale_id]);

// Déterminer l'espacement en fonction du nombre de produits
$productCount = count($saleDetails);
if ($productCount <= 3) {
    $spacingClass = 'spacing-large';
} elseif ($productCount <= 8) {
    $spacingClass = 'spacing-medium';
} else {
    $spacingClass = 'spacing-small';
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture - <?php echo $sale['numero_vente']; ?></title>
    <style>
        @media print {
            body { margin: 0; }
            .no-print { display: none !important; }
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            margin: 10px;
            font-size: 10px;
            line-height: 1.2;
            color: #333;
            background-color: white;
        }
        
        .container {
            max-width: 100%;
            margin: 0 auto;
            background: white;
            border: 1px solid #ddd;
        }
        
        .header {
            background: #667eea;
            color: white;
            padding: 8px;
            text-align: center;
        }
        
        .company-name {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        
        .company-info {
            font-size: 8px;
            opacity: 0.9;
        }
        
        .company-description {
            font-size: 7px;
            margin-top: 2px;
            opacity: 0.8;
        }
        
        .content {
            padding: 8px;
        }
        
        .sale-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            background: #f8f9fa;
            padding: 8px;
            border-left: 2px solid #667eea;
        }
        
        .sale-details {
            flex: 1;
        }
        
        .sale-number {
            font-size: 6px;
            font-weight: bold;
            margin-bottom: 3px;
            color: #667eea;
        }
        
        .sale-details div {
            margin-bottom: 2px;
            color: #666;
            font-size: 8px;
        }
        
        .sale-details strong {
            color: #333;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background: white;
            font-size: 8px;
        }
        
        th {
            background: #667eea;
            color: white;
            padding: 6px 8px;
            text-align: left;
            font-weight: 600;
            font-size: 8px;
        }
        
        td {
            padding: 4px 8px;
            border-bottom: 1px solid #eee;
            color: #333;
        }
        
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .total-row {
            font-weight: bold;
            background: #28a745 !important;
            color: white;
        }
        
        .total-row td {
            color: white;
        }
        
        .footer {
            background: #f8f9fa;
            padding: 8px;
            text-align: center;
            border-top: 1px solid #dee2e6;
        }
        
        .footer p {
            margin-bottom: 3px;
            color: #666;
            font-size: 7px;
        }
        
        .footer strong {
            color: #667eea;
        }
        
        .no-print {
            margin-bottom: 10px;
            text-align: center;
        }
        
        .btn {
            padding: 8px 16px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 0 5px;
            font-weight: 500;
            font-size: 12px;
        }
        
        .btn:hover {
            background: #5a6fd8;
        }
        
        .invoice-title {
            font-size: 12px;
            font-weight: bold;
            color: #667eea;
            text-align: center;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        
        .amount-cell {
            text-align: right;
            font-weight: 600;
        }
        
        .quantity-cell {
            text-align: center;
        }
        
        /* Espacement adaptatif */
        .spacing-large .content {
            padding: 20px;
        }
        
        .spacing-large .sale-info {
            margin-bottom: 20px;
            padding: 12px;
        }
        
        .spacing-large table {
            margin-bottom: 20px;
        }
        
        .spacing-large th,
        .spacing-large td {
            padding: 8px 10px;
        }
        
        .spacing-large .footer {
            padding: 12px;
        }
        
        .spacing-medium .content {
            padding: 12px;
        }
        
        .spacing-medium .sale-info {
            margin-bottom: 15px;
            padding: 10px;
        }
        
        .spacing-medium table {
            margin-bottom: 15px;
        }
        
        .spacing-medium th,
        .spacing-medium td {
            padding: 6px 8px;
        }
        
        .spacing-medium .footer {
            padding: 10px;
        }
        
        .spacing-small .content {
            padding: 8px;
        }
        
        .spacing-small .sale-info {
            margin-bottom: 8px;
            padding: 6px;
        }
        
        .spacing-small table {
            margin-bottom: 8px;
        }
        
        .spacing-small th,
        .spacing-small td {
            padding: 3px 6px;
        }
        
        .spacing-small .footer {
            padding: 6px;
        }
        
        @media print {
            body {
                background: white;
            }
            .container {
                box-shadow: none;
                border: none;
            }
            .header {
                background: #667eea !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            .total-row {
                background: #28a745 !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn" onclick="window.print()">🖨️ Imprimer</button>
        <a href="sales.php" class="btn">← Retour aux ventes</a>
    </div>
    
    <div class="container <?php echo $spacingClass; ?>">
        <div class="header">
            <div class="company-name">Droguerie El MAHDI</div>
            <div class="company-description">Vente de matériel de construction, Menuiserie, Électricité, Plomberie</div>
            <div class="company-info">
                📞 Téléphone: 0662261947
            </div>
        </div>
        
        <div class="content">
            <div class="invoice-title">Facture</div>
            
            <div class="sale-info">
                <div class="sale-details">
                    <div class="sale-number">N° <?php 
                        $numero = htmlspecialchars($sale['numero_vente']);
                        // Extraire les 6 derniers caractères ou le numéro complet s'il fait moins de 6 caractères
                        echo strlen($numero) > 6 ? substr($numero, -6) : $numero;
                    ?></div>
                    <div><strong>Date:</strong> <?php echo formatDateTime($sale['date_vente']); ?></div>
                    <div><strong>Vendeur:</strong> <?php echo htmlspecialchars($sale['utilisateur_nom'] ?? 'Administrateur'); ?></div>
                    <?php if (!empty($sale['client_name'])): ?>
                        <div><strong>Client:</strong> <?php echo htmlspecialchars($sale['client_name']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($sale['client_phone'])): ?>
                        <div><strong>Téléphone:</strong> <?php echo htmlspecialchars($sale['client_phone']); ?></div>
                    <?php endif; ?>
                </div>
                <div>
                    <div><strong>Mode de paiement:</strong> <?php echo ucfirst($sale['mode_paiement']); ?></div>
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Code-barres</th>
                        <th>Quantité</th>
                        <th>Prix unitaire</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($saleDetails as $detail): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($detail['produit_nom']); ?></strong></td>
                            <td><?php echo htmlspecialchars($detail['code_barres']); ?></td>
                            <td class="quantity-cell"><?php echo $detail['quantite']; ?></td>
                            <td class="amount-cell"><?php echo formatCurrency($detail['prix_unitaire']); ?></td>
                            <td class="amount-cell"><strong><?php echo formatCurrency($detail['total_ligne']); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" style="text-align: right;"><strong>Total:</strong></td>
                        <td class="amount-cell"><strong><?php echo formatCurrency($sale['total']); ?></strong></td>
                    </tr>
                    <?php if ($sale['remise'] > 0): ?>
                        <tr>
                            <td colspan="4" style="text-align: right;"><strong>Remise:</strong></td>
                            <td class="amount-cell"><strong>-<?php echo formatCurrency($sale['remise']); ?></strong></td>
                        </tr>
                    <?php endif; ?>
                    <tr class="total-row">
                        <td colspan="4" style="text-align: right;"><strong>Total final:</strong></td>
                        <td class="amount-cell"><strong><?php echo formatCurrency($sale['total_final']); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <div class="footer">
            <p><strong>Merci pour votre confiance !</strong></p>
            <p>Pour toute question, contactez-nous au <strong>0662261947</strong></p>
        </div>
    </div>
</body>
</html>
