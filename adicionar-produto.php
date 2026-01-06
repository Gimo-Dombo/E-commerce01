<?php
// adicionar-produto.php
session_start();
require_once 'config/database.php';

// Verificar autenticação e permissões
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'vendedor') {
    header('Location: ../login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$userId = $_SESSION['user_id'];
$productId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$isEdit = $productId > 0;
$product = null;
$atacadoPrices = [];
$errors = [];
$success = '';

// Verificar se o produto pertence ao vendedor
if ($isEdit) {
    $stmt = $conn->prepare("SELECT p.*, l.nome_loja 
                           FROM produtos p 
                           JOIN lojas l ON p.vendedor_id = l.usuario_id 
                           WHERE p.id = ? AND p.vendedor_id = ?");
    $stmt->execute([$productId, $userId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        header('Location: dashboard.php');
        exit();
    }
    
    // Buscar preços de atacado
    $stmt = $conn->prepare("SELECT * FROM produto_atacado WHERE produto_id = ? ORDER BY tipo_atacado, quantidade_minima");
    $stmt->execute([$productId]);
    $atacadoPrices = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Buscar categorias
$categories = [];
$stmt = $conn->prepare("SELECT id, nome FROM categorias WHERE ativo = TRUE ORDER BY nome");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Coletar dados
    $nome = trim($_POST['nome'] ?? '');
    $categoria_id = intval($_POST['categoria_id'] ?? 0);
    $descricao = trim($_POST['descricao'] ?? '');
    $preco = floatval($_POST['preco'] ?? 0);
    $preco_promocional = !empty($_POST['preco_promocional']) ? floatval($_POST['preco_promocional']) : null;
    $preco_compra = !empty($_POST['preco_compra']) ? floatval($_POST['preco_compra']) : null;
    $quantidade = intval($_POST['quantidade'] ?? 0);
    $unidade_medida = trim($_POST['unidade_medida'] ?? 'unidade');
    $sku = trim($_POST['sku'] ?? '');
    $marca = trim($_POST['marca'] ?? '');
    $peso = !empty($_POST['peso']) ? floatval($_POST['peso']) : null;
    $dimensoes = trim($_POST['dimensoes'] ?? '');
    $garantia_meses = !empty($_POST['garantia_meses']) ? intval($_POST['garantia_meses']) : null;
    $tempo_preparacao = intval($_POST['tempo_preparacao'] ?? 0);
    $tags = trim($_POST['tags'] ?? '');
    $em_oferta = isset($_POST['em_oferta']) ? 1 : 0;
    $oferta_relampago = isset($_POST['oferta_relampago']) ? 1 : 0;
    $data_fim_oferta = !empty($_POST['data_fim_oferta']) ? $_POST['data_fim_oferta'] : null;
    $destaque = isset($_POST['destaque']) ? 1 : 0;
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    // Validações
    if (empty($nome)) $errors[] = "Nome do produto é obrigatório";
    if ($categoria_id <= 0) $errors[] = "Categoria é obrigatória";
    if ($preco <= 0) $errors[] = "Preço de venda é obrigatório";
    if ($quantidade < 0) $errors[] = "Quantidade inválida";
    
    if (empty($errors)) {
        try {
            $conn->beginTransaction();
            
            if ($isEdit) {
                // Atualizar produto
                $sql = "UPDATE produtos SET 
                        nome = ?, categoria_id = ?, descricao = ?, 
                        preco = ?, preco_promocional = ?, preco_compra = ?,
                        quantidade = ?, unidade_medida = ?, sku = ?, marca = ?,
                        peso = ?, dimensoes = ?, garantia_meses = ?,
                        tempo_preparacao = ?, tags = ?, em_oferta = ?,
                        oferta_relampago = ?, data_fim_oferta = ?, destaque = ?,
                        ativo = ?, data_atualizacao = NOW()
                        WHERE id = ? AND vendedor_id = ?";
                
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    $nome, $categoria_id, $descricao,
                    $preco, $preco_promocional, $preco_compra,
                    $quantidade, $unidade_medida, $sku, $marca,
                    $peso, $dimensoes, $garantia_meses,
                    $tempo_preparacao, $tags, $em_oferta,
                    $oferta_relampago, $data_fim_oferta, $destaque,
                    $ativo, $productId, $userId
                ]);
                
                $success = "Produto atualizado com sucesso!";
            } else {
                // Inserir novo produto
                $sql = "INSERT INTO produtos (
                    nome, categoria_id, descricao, preco, preco_promocional,
                    preco_compra, quantidade, unidade_medida, sku, marca,
                    peso, dimensoes, garantia_meses, tempo_preparacao,
                    tags, em_oferta, oferta_relampago, data_fim_oferta,
                    destaque, ativo, vendedor_id, novo
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    $nome, $categoria_id, $descricao, $preco, $preco_promocional,
                    $preco_compra, $quantidade, $unidade_medida, $sku, $marca,
                    $peso, $dimensoes, $garantia_meses, $tempo_preparacao,
                    $tags, $em_oferta, $oferta_relampago, $data_fim_oferta,
                    $destaque, $ativo, $userId, 1
                ]);
                
                $productId = $conn->lastInsertId();
                $success = "Produto cadastrado com sucesso!";
            }
            
            // Processar preços de atacado
            if (isset($_POST['atacado_tipo'])) {
                $atacadoTipos = $_POST['atacado_tipo'];
                $atacadoQuantidades = $_POST['atacado_quantidade'];
                $atacadoPrecos = $_POST['atacado_preco'];
                $atacadoDescontos = $_POST['atacado_desconto'];
                
                // Remover preços antigos
                $conn->prepare("DELETE FROM produto_atacado WHERE produto_id = ?")->execute([$productId]);
                
                for ($i = 0; $i < count($atacadoTipos); $i++) {
                    if (!empty($atacadoQuantidades[$i]) && !empty($atacadoPrecos[$i])) {
                        $stmt = $conn->prepare("INSERT INTO produto_atacado 
                            (produto_id, tipo_atacado, quantidade_minima, preco_atacado, desconto_percent)
                            VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([
                            $productId,
                            $atacadoTipos[$i],
                            intval($atacadoQuantidades[$i]),
                            floatval($atacadoPrecos[$i]),
                            !empty($atacadoDescontos[$i]) ? floatval($atacadoDescontos[$i]) : null
                        ]);
                    }
                }
            }
            
            // Processar upload de imagem principal
            if (isset($_FILES['imagem_principal']) && $_FILES['imagem_principal']['error'] == 0) {
                $uploadDir = '../assets/uploads/produtos/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $fileName = time() . '_' . basename($_FILES['imagem_principal']['name']);
                $targetFile = $uploadDir . $fileName;
                
                // Validar tipo de imagem
                $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
                $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                if (in_array($imageFileType, $allowedTypes)) {
                    if (move_uploaded_file($_FILES['imagem_principal']['tmp_name'], $targetFile)) {
                        // Atualizar imagem do produto
                        $stmt = $conn->prepare("UPDATE produtos SET imagem_principal = ? WHERE id = ?");
                        $stmt->execute([$fileName, $productId]);
                    }
                }
            }
            
            // Processar imagens adicionais
            if (isset($_FILES['imagens_adicionais'])) {
                foreach ($_FILES['imagens_adicionais']['tmp_name'] as $key => $tmpName) {
                    if ($_FILES['imagens_adicionais']['error'][$key] == 0) {
                        $fileName = time() . '_' . $key . '_' . basename($_FILES['imagens_adicionais']['name'][$key]);
                        $targetFile = $uploadDir . $fileName;
                        
                        $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
                        if (in_array($imageFileType, $allowedTypes)) {
                            if (move_uploaded_file($tmpName, $targetFile)) {
                                $stmt = $conn->prepare("INSERT INTO produto_imagens (produto_id, url_imagem) VALUES (?, ?)");
                                $stmt->execute([$productId, $fileName]);
                            }
                        }
                    }
                }
            }
            
            $conn->commit();
            
            // Registrar log
            $acao = $isEdit ? 'atualizou' : 'cadastrou';
            $stmt = $conn->prepare("INSERT INTO logs (usuario_id, acao, descricao, ip_address) VALUES (?, ?, ?, ?)");
            $stmt->execute([$userId, $acao . '_produto', "Produto: {$nome} (ID: {$productId})", $_SERVER['REMOTE_ADDR']]);
            
            if (!$isEdit) {
                header("Location: editar-produto.php?id={$productId}&success=1");
                exit();
            }
            
        } catch (PDOException $e) {
            $conn->rollBack();
            $errors[] = "Erro ao salvar produto: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isEdit ? 'Editar Produto' : 'Adicionar Produto'; ?> - Xhalunga Marketplace</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
   
      <!-- CSS Global -->
    <link rel="stylesheet" href="css/global.css">
    
    <!-- CSS Específico -->
    <link rel="stylesheet" href="css/product-form.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
   
   <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            margin-bottom: 30px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
            color: white;
        }
        
        .logo i {
            font-size: 2rem;
        }
        
        .logo h1 {
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .nav-links {
            display: flex;
            gap: 20px;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .nav-links a:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .form-header {
            margin-bottom: 30px;
            text-align: center;
        }
        
        .form-header h2 {
            color: #333;
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .form-header p {
            color: #666;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
            background: white;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-row {
            display: flex;
            gap: 20px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
        }
        
        .file-input {
            padding: 10px;
            border: 2px dashed #e0e0e0;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .file-input:hover {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
        }
        
        .file-input input[type="file"] {
            display: none;
        }
        
        .image-preview {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        
        .image-preview img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e0e0e0;
        }
        
        .atacado-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .atacado-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr auto;
            gap: 10px;
            align-items: end;
            margin-bottom: 10px;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-add {
            background: #17a2b8;
            color: white;
            padding: 8px 15px;
            font-size: 14px;
        }
        
        .btn-remove {
            background: transparent;
            color: #dc3545;
            border: 1px solid #dc3545;
            padding: 8px;
            font-size: 14px;
        }
        
        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 20px;
            border-top: 2px solid #e0e0e0;
            margin-top: 30px;
        }
        
        .price-display {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #4caf50;
        }
        
        .price-display h4 {
            color: #2e7d32;
            margin-bottom: 10px;
        }
        
        .price-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        
        .price-item.total {
            font-weight: bold;
            font-size: 1.2rem;
            color: #1b5e20;
            border-top: 2px solid #4caf50;
            padding-top: 10px;
            margin-top: 10px;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .atacado-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .header {
                flex-direction: column;
                gap: 20px;
            }
            
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <i class="fas fa-store-alt"></i>
                <h1>Xhalunga Marketplace</h1>
            </div>
            <div class="nav-links">
                <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="produtos.php"><i class="fas fa-box"></i> Meus Produtos</a>
                <a href="../index.php"><i class="fas fa-home"></i> Início</a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>
        
        <div class="form-container">
            <div class="form-header">
                <h2><?php echo $isEdit ? 'Editar Produto' : 'Adicionar Novo Produto'; ?></h2>
                <p>Preencha todos os campos obrigatórios (*) para <?php echo $isEdit ? 'atualizar' : 'cadastrar'; ?> seu produto</p>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" id="productForm">
                <div class="form-grid">
                    <!-- Informações Básicas -->
                    <div class="form-group">
                        <label for="nome">Nome do Produto *</label>
                        <input type="text" id="nome" name="nome" class="form-control" 
                               value="<?php echo htmlspecialchars($product['nome'] ?? ''); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria_id">Categoria *</label>
                        <select id="categoria_id" name="categoria_id" class="form-control" required>
                            <option value="">Selecione uma categoria</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"
                                    <?php echo ($product['categoria_id'] ?? 0) == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="sku">SKU/Código do Produto</label>
                        <input type="text" id="sku" name="sku" class="form-control" 
                               value="<?php echo htmlspecialchars($product['sku'] ?? ''); ?>">
                        <small>Código único para identificação do produto</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="marca">Marca</label>
                        <input type="text" id="marca" name="marca" class="form-control" 
                               value="<?php echo htmlspecialchars($product['marca'] ?? ''); ?>">
                    </div>
                    
                    <!-- Preços -->
                    <div class="form-group">
                        <label for="preco">Preço de Venda (MZN) *</label>
                        <input type="number" id="preco" name="preco" class="form-control" 
                               step="0.01" min="0"
                               value="<?php echo $product['preco'] ?? ''; ?>" 
                               required onchange="calculatePrices()">
                    </div>
                    
                    <div class="form-group">
                        <label for="preco_promocional">Preço Promocional (MZN)</label>
                        <input type="number" id="preco_promocional" name="preco_promocional" 
                               class="form-control" step="0.01" min="0"
                               value="<?php echo $product['preco_promocional'] ?? ''; ?>"
                               onchange="calculatePrices()">
                    </div>
                    
                    <div class="form-group">
                        <label for="preco_compra">Preço de Compra (MZN)</label>
                        <input type="number" id="preco_compra" name="preco_compra" 
                               class="form-control" step="0.01" min="0"
                               value="<?php echo $product['preco_compra'] ?? ''; ?>">
                        <small>Visível apenas para você</small>
                    </div>
                    
                    <!-- Quantidade e Medida -->
                    <div class="form-group">
                        <label for="quantidade">Quantidade em Estoque *</label>
                        <input type="number" id="quantidade" name="quantidade" 
                               class="form-control" min="0"
                               value="<?php echo $product['quantidade'] ?? 0; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="unidade_medida">Unidade de Medida</label>
                        <select id="unidade_medida" name="unidade_medida" class="form-control">
                            <option value="unidade" <?php echo ($product['unidade_medida'] ?? 'unidade') == 'unidade' ? 'selected' : ''; ?>>Unidade</option>
                            <option value="par" <?php echo ($product['unidade_medida'] ?? '') == 'par' ? 'selected' : ''; ?>>Par</option>
                            <option value="kg" <?php echo ($product['unidade_medida'] ?? '') == 'kg' ? 'selected' : ''; ?>>Quilograma (kg)</option>
                            <option value="g" <?php echo ($product['unidade_medida'] ?? '') == 'g' ? 'selected' : ''; ?>>Grama (g)</option>
                            <option value="litro" <?php echo ($product['unidade_medida'] ?? '') == 'litro' ? 'selected' : ''; ?>>Litro</option>
                            <option value="ml" <?php echo ($product['unidade_medida'] ?? '') == 'ml' ? 'selected' : ''; ?>>Mililitro (ml)</option>
                            <option value="m" <?php echo ($product['unidade_medida'] ?? '') == 'm' ? 'selected' : ''; ?>>Metro (m)</option>
                            <option value="cm" <?php echo ($product['unidade_medida'] ?? '') == 'cm' ? 'selected' : ''; ?>>Centímetro (cm)</option>
                        </select>
                    </div>
                    
                    <!-- Detalhes Físicos -->
                    <div class="form-group">
                        <label for="peso">Peso (kg)</label>
                        <input type="number" id="peso" name="peso" class="form-control" 
                               step="0.01" min="0"
                               value="<?php echo $product['peso'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="dimensoes">Dimensões (L x A x P cm)</label>
                        <input type="text" id="dimensoes" name="dimensoes" class="form-control" 
                               placeholder="Ex: 30x20x15"
                               value="<?php echo htmlspecialchars($product['dimensoes'] ?? ''); ?>">
                    </div>
                    
                    <!-- Garantia e Preparação -->
                    <div class="form-group">
                        <label for="garantia_meses">Garantia (meses)</label>
                        <input type="number" id="garantia_meses" name="garantia_meses" 
                               class="form-control" min="0"
                               value="<?php echo $product['garantia_meses'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="tempo_preparacao">Tempo de Preparação (dias)</label>
                        <input type="number" id="tempo_preparacao" name="tempo_preparacao" 
                               class="form-control" min="0"
                               value="<?php echo $product['tempo_preparacao'] ?? 0; ?>">
                        <small>Tempo necessário para preparar o produto para envio</small>
                    </div>
                </div>
                
                <!-- Descrição Detalhada -->
                <div class="form-group">
                    <label for="descricao">Descrição Detalhada *</label>
                    <textarea id="descricao" name="descricao" class="form-control" required><?php echo htmlspecialchars($product['descricao'] ?? ''); ?></textarea>
                </div>
                
                <!-- Tags -->
                <div class="form-group">
                    <label for="tags">Tags/Palavras-chave</label>
                    <input type="text" id="tags" name="tags" class="form-control" 
                           placeholder="Separar por vírgula"
                           value="<?php echo htmlspecialchars($product['tags'] ?? ''); ?>">
                    <small>Ex: eletrônico, smartphone, tecnologia</small>
                </div>
                
                <!-- Imagens -->
                <div class="form-group">
                    <label>Imagem Principal *</label>
                    <div class="file-input">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <span>Clique para selecionar a imagem principal</span>
                        <input type="file" name="imagem_principal" accept="image/*" id="imagem_principal">
                    </div>
                    <div class="image-preview" id="imagem_principal_preview">
                        <?php if ($isEdit && !empty($product['imagem_principal'])): ?>
                            <img src="../assets/uploads/produtos/<?php echo htmlspecialchars($product['imagem_principal']); ?>" 
                                 alt="Imagem atual">
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Imagens Adicionais</label>
                    <div class="file-input">
                        <i class="fas fa-images"></i>
                        <span>Selecione múltiplas imagens (até 5)</span>
                        <input type="file" name="imagens_adicionais[]" multiple accept="image/*" id="imagens_adicionais">
                    </div>
                    <div class="image-preview" id="imagens_adicionais_preview"></div>
                </div>
                
                <!-- Opções -->
                <div class="form-group">
                    <label>Opções do Produto</label>
                    <div class="checkbox-group">
                        <input type="checkbox" id="em_oferta" name="em_oferta" value="1"
                               <?php echo ($product['em_oferta'] ?? 0) ? 'checked' : ''; ?>>
                        <label for="em_oferta">Produto em Oferta</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="oferta_relampago" name="oferta_relampago" value="1"
                               <?php echo ($product['oferta_relampago'] ?? 0) ? 'checked' : ''; ?>>
                        <label for="oferta_relampago">Oferta Relâmpago</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="destaque" name="destaque" value="1"
                               <?php echo ($product['destaque'] ?? 0) ? 'checked' : ''; ?>>
                        <label for="destaque">Destacar Produto</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="ativo" name="ativo" value="1"
                               <?php echo !$isEdit || ($product['ativo'] ?? 1) ? 'checked' : ''; ?>>
                        <label for="ativo">Produto Ativo (visível no site)</label>
                    </div>
                </div>
                
                <!-- Data fim oferta -->
                <div class="form-group" id="data_fim_oferta_container" style="display: none;">
                    <label for="data_fim_oferta">Data Final da Oferta</label>
                    <input type="datetime-local" id="data_fim_oferta" name="data_fim_oferta" 
                           class="form-control"
                           value="<?php echo $product['data_fim_oferta'] ?? ''; ?>">
                </div>
                
                <!-- Preços de Atacado -->
                <div class="atacado-section">
                    <h3><i class="fas fa-boxes"></i> Preços de Atacado</h3>
                    <p>Configure preços especiais para compras em quantidade</p>
                    
                    <div id="atacado_rows">
                        <?php if (!empty($atacadoPrices)): ?>
                            <?php foreach ($atacadoPrices as $index => $atacado): ?>
                                <div class="atacado-row">
                                    <div class="form-group">
                                        <label>Tipo de Atacado</label>
                                        <select name="atacado_tipo[]" class="form-control">
                                            <option value="normal" <?php echo $atacado['tipo_atacado'] == 'normal' ? 'selected' : ''; ?>>Atacado Normal</option>
                                            <option value="especial" <?php echo $atacado['tipo_atacado'] == 'especial' ? 'selected' : ''; ?>>Atacado Especial</option>
                                            <option value="revendedor" <?php echo $atacado['tipo_atacado'] == 'revendedor' ? 'selected' : ''; ?>>Revendedores</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Quantidade Mínima</label>
                                        <input type="number" name="atacado_quantidade[]" 
                                               class="form-control" min="1"
                                               value="<?php echo $atacado['quantidade_minima']; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Preço Atacado (MZN)</label>
                                        <input type="number" name="atacado_preco[]" 
                                               class="form-control" step="0.01" min="0"
                                               value="<?php echo $atacado['preco_atacado']; ?>"
                                               onchange="calculateAtacadoPrice(this, <?php echo $index; ?>)">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Desconto (%)</label>
                                        <input type="number" name="atacado_desconto[]" 
                                               class="form-control" step="0.01" min="0" max="100"
                                               value="<?php echo $atacado['desconto_percent']; ?>"
                                               onchange="calculateAtacadoPrice(this, <?php echo $index; ?>)">
                                    </div>
                                    
                                    <div class="form-group">
                                        <button type="button" class="btn btn-remove" onclick="removeAtacadoRow(this)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    
                                    <div class="price-display" id="atacado_calc_<?php echo $index; ?>">
                                        <div class="price-item">
                                            <span>Preço Unitário:</span>
                                            <span>MT <span id="unit_price_<?php echo $index; ?>"><?php echo number_format($atacado['preco_atacado'] / $atacado['quantidade_minima'], 2); ?></span></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="atacado-row">
                                <div class="form-group">
                                    <label>Tipo de Atacado</label>
                                    <select name="atacado_tipo[]" class="form-control">
                                        <option value="normal">Atacado Normal</option>
                                        <option value="especial">Atacado Especial</option>
                                        <option value="revendedor">Revendedores</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Quantidade Mínima</label>
                                    <input type="number" name="atacado_quantidade[]" 
                                           class="form-control" min="1" value="10">
                                </div>
                                
                                <div class="form-group">
                                    <label>Preço Atacado (MZN)</label>
                                    <input type="number" name="atacado_preco[]" 
                                           class="form-control" step="0.01" min="0"
                                           onchange="calculateAtacadoPrice(this, 0)">
                                </div>
                                
                                <div class="form-group">
                                    <label>Desconto (%)</label>
                                    <input type="number" name="atacado_desconto[]" 
                                           class="form-control" step="0.01" min="0" max="100"
                                           onchange="calculateAtacadoPrice(this, 0)">
                                </div>
                                
                                <div class="form-group">
                                    <button type="button" class="btn btn-remove" onclick="removeAtacadoRow(this)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                                
                                <div class="price-display" id="atacado_calc_0">
                                    <div class="price-item">
                                        <span>Preço Unitário:</span>
                                        <span>MT <span id="unit_price_0">0.00</span></span>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <button type="button" class="btn btn-add" onclick="addAtacadoRow()">
                        <i class="fas fa-plus"></i> Adicionar Outro Nível de Atacado
                    </button>
                </div>
                
                <!-- Exibição de Preços -->
                <div class="price-display" id="price_summary">
                    <h4><i class="fas fa-calculator"></i> Resumo de Preços</h4>
                    <div class="price-item">
                        <span>Preço Original:</span>
                        <span>MT <span id="original_price">0.00</span></span>
                    </div>
                    <div class="price-item">
                        <span>Desconto:</span>
                        <span id="discount_amount">MT 0.00</span>
                    </div>
                    <div class="price-item total">
                        <span>Preço Final:</span>
                        <span>MT <span id="final_price">0.00</span></span>
                    </div>
                </div>
                
                <div class="form-actions">
                    <div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo $isEdit ? 'Atualizar Produto' : 'Cadastrar Produto'; ?>
                        </button>
                        <a href="produtos.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                    
                    <?php if ($isEdit): ?>
                        <button type="button" class="btn btn-danger" onclick="confirmDelete()">
                            <i class="fas fa-trash"></i> Excluir Produto
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        let atacadoRowCount = <?php echo count($atacadoPrices); ?>;
        
        // Calcular preços
        function calculatePrices() {
            const preco = parseFloat(document.getElementById('preco').value) || 0;
            const precoPromo = parseFloat(document.getElementById('preco_promocional').value) || preco;
            
            const finalPrice = precoPromo < preco ? precoPromo : preco;
            const discount = precoPromo < preco ? preco - precoPromo : 0;
            
            document.getElementById('original_price').textContent = preco.toFixed(2);
            document.getElementById('discount_amount').textContent = `MT ${discount.toFixed(2)}`;
            document.getElementById('final_price').textContent = finalPrice.toFixed(2);
        }
        
        // Calcular preço atacado
        function calculateAtacadoPrice(input, index) {
            const row = input.closest('.atacado-row');
            const quantidade = parseInt(row.querySelector('input[name="atacado_quantidade[]"]').value) || 1;
            const precoAtacado = parseFloat(row.querySelector('input[name="atacado_preco[]"]').value) || 0;
            const desconto = parseFloat(row.querySelector('input[name="atacado_desconto[]"]').value) || 0;
            
            let precoUnitario = precoAtacado;
            if (quantidade > 0) {
                precoUnitario = precoAtacado / quantidade;
                if (desconto > 0) {
                    precoUnitario = precoUnitario * (1 - desconto / 100);
                }
            }
            
            document.getElementById(`unit_price_${index}`).textContent = precoUnitario.toFixed(2);
        }
        
        // Adicionar linha de atacado
        function addAtacadoRow() {
            atacadoRowCount++;
            const template = `
                <div class="atacado-row">
                    <div class="form-group">
                        <label>Tipo de Atacado</label>
                        <select name="atacado_tipo[]" class="form-control">
                            <option value="normal">Atacado Normal</option>
                            <option value="especial">Atacado Especial</option>
                            <option value="revendedor">Revendedores</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Quantidade Mínima</label>
                        <input type="number" name="atacado_quantidade[]" 
                               class="form-control" min="1" value="10">
                    </div>
                    
                    <div class="form-group">
                        <label>Preço Atacado (MZN)</label>
                        <input type="number" name="atacado_preco[]" 
                               class="form-control" step="0.01" min="0"
                               onchange="calculateAtacadoPrice(this, ${atacadoRowCount})">
                    </div>
                    
                    <div class="form-group">
                        <label>Desconto (%)</label>
                        <input type="number" name="atacado_desconto[]" 
                               class="form-control" step="0.01" min="0" max="100"
                               onchange="calculateAtacadoPrice(this, ${atacadoRowCount})">
                    </div>
                    
                    <div class="form-group">
                        <button type="button" class="btn btn-remove" onclick="removeAtacadoRow(this)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                    
                    <div class="price-display" id="atacado_calc_${atacadoRowCount}">
                        <div class="price-item">
                            <span>Preço Unitário:</span>
                            <span>MT <span id="unit_price_${atacadoRowCount}">0.00</span></span>
                        </div>
                    </div>
                </div>`;
            
            document.getElementById('atacado_rows').insertAdjacentHTML('beforeend', template);
        }
        
        // Remover linha de atacado
        function removeAtacadoRow(button) {
            const rows = document.querySelectorAll('.atacado-row');
            if (rows.length > 1) {
                button.closest('.atacado-row').remove();
            }
        }
        
        // Preview de imagens
        document.getElementById('imagem_principal').addEventListener('change', function(e) {
            const preview = document.getElementById('imagem_principal_preview');
            preview.innerHTML = '';
            
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    preview.appendChild(img);
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
        
        document.getElementById('imagens_adicionais').addEventListener('change', function(e) {
            const preview = document.getElementById('imagens_adicionais_preview');
            preview.innerHTML = '';
            
            const files = Array.from(this.files).slice(0, 5); // Limitar a 5 imagens
            
            files.forEach(file => {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        preview.appendChild(img);
                    }
                    reader.readAsDataURL(file);
                }
            });
        });
        
        // Mostrar/ocultar data fim oferta
        document.getElementById('oferta_relampago').addEventListener('change', function() {
            const container = document.getElementById('data_fim_oferta_container');
            container.style.display = this.checked ? 'block' : 'none';
        });
        
        // Inicializar
        document.addEventListener('DOMContentLoaded', function() {
            calculatePrices();
            
            // Verificar oferta relâmpago
            if (document.getElementById('oferta_relampago').checked) {
                document.getElementById('data_fim_oferta_container').style.display = 'block';
            }
            
            // Calcular preços atacado existentes
            for (let i = 0; i < atacadoRowCount; i++) {
                const row = document.querySelector(`#atacado_calc_${i}`)?.closest('.atacado-row');
                if (row) {
                    calculateAtacadoPrice(row.querySelector('input[name="atacado_preco[]"]'), i);
                }
            }
        });
        
        // Confirmar exclusão
        function confirmDelete() {
            if (confirm('Tem certeza que deseja excluir este produto? Esta ação não pode ser desfeita.')) {
                window.location.href = `excluir-produto.php?id=<?php echo $productId; ?>`;
            }
        }
    </script>
</body>
</html>