<?php
// api/v1/products.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../../config/database.php';

// Verificar método da requisição
$method = $_SERVER['REQUEST_METHOD'];

// Obter parâmetros da URL
$request_uri = $_SERVER['REQUEST_URI'];
$uri_parts = explode('/', $request_uri);
$endpoint = end($uri_parts);

// Conexão com o banco de dados
$db = new Database();
$conn = $db->getConnection();

if (!$conn) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro na conexão com o banco de dados']);
    exit;
}

// Autenticação via API Key
function authenticate() {
    $headers = getallheaders();
    
    if (!isset($headers['Authorization'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Token de autorização não fornecido']);
        exit;
    }
    
    $token = str_replace('Bearer ', '', $headers['Authorization']);
    
    // Verificar token (simplificado - em produção use JWT)
    if ($token !== 'demo-api-key') {
        http_response_code(401);
        echo json_encode(['error' => 'Token inválido']);
        exit;
    }
    
    return true;
}

// Rotas da API
switch ($method) {
    case 'GET':
        handleGetRequest($conn, $endpoint);
        break;
        
    case 'POST':
        handlePostRequest($conn, $endpoint);
        break;
        
    case 'PUT':
        handlePutRequest($conn, $endpoint);
        break;
        
    case 'DELETE':
        handleDeleteRequest($conn, $endpoint);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método não permitido']);
        break;
}

// Manipular requisições GET
function handleGetRequest($conn, $endpoint) {
    switch ($endpoint) {
        case 'products':
            getProducts($conn);
            break;
            
        case 'categories':
            getCategories($conn);
            break;
            
        case 'featured':
            getFeaturedProducts($conn);
            break;
            
        case 'flash-deals':
            getFlashDeals($conn);
            break;
            
        default:
            // Verificar se é um ID de produto
            if (is_numeric($endpoint)) {
                getProductById($conn, $endpoint);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Endpoint não encontrado']);
            }
            break;
    }
}

// Obter lista de produtos
function getProducts($conn) {
    try {
        // Parâmetros da query
        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $limit = isset($_GET['limit']) ? min(50, max(1, intval($_GET['limit']))) : 20;
        $offset = ($page - 1) * $limit;
        
        $category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : 0;
        $max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : 0;
        $sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'created_at';
        $sort_order = isset($_GET['sort_order']) ? $_GET['sort_order'] : 'desc';
        
        // Construir query
        $where = ["p.status = 'ativo'"];
        $params = [];
        
        if ($category_id > 0) {
            $where[] = "p.categoria_id = :category_id";
            $params[':category_id'] = $category_id;
        }
        
        if (!empty($search)) {
            $where[] = "(p.nome LIKE :search OR p.descricao LIKE :search)";
            $params[':search'] = "%$search%";
        }
        
        if ($min_price > 0) {
            $where[] = "p.preco >= :min_price";
            $params[':min_price'] = $min_price;
        }
        
        if ($max_price > 0) {
            $where[] = "p.preco <= :max_price";
            $params[':max_price'] = $max_price;
        }
        
        $where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        // Ordenação
        $order_by = 'p.criado_em DESC';
        switch ($sort_by) {
            case 'price':
                $order_by = "p.preco $sort_order";
                break;
            case 'name':
                $order_by = "p.nome $sort_order";
                break;
            case 'rating':
                $order_by = "p.avaliacao $sort_order";
                break;
            case 'popularity':
                $order_by = "p.visualizacoes $sort_order";
                break;
        }
        
        // Contar total
        $count_query = "SELECT COUNT(*) as total FROM produtos p $where_clause";
        $stmt = $conn->prepare($count_query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $total_result = $stmt->fetch(PDO::FETCH_ASSOC);
        $total = $total_result['total'];
        
        // Obter produtos
        $query = "SELECT p.*, 
                         c.nome as categoria_nome,
                         u.nome_completo as vendedor_nome,
                         l.nome_loja,
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem_principal
                  FROM produtos p
                  LEFT JOIN categorias c ON p.categoria_id = c.id
                  LEFT JOIN usuarios u ON p.vendedor_id = u.id
                  LEFT JOIN lojas l ON p.vendedor_id = l.vendedor_id
                  $where_clause
                  ORDER BY $order_by
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Formatar resposta
        $response = [
            'success' => true,
            'data' => [
                'products' => $products,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ]
            ]
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao buscar produtos: ' . $e->getMessage()]);
    }
}

// Obter produto por ID
function getProductById($conn, $id) {
    try {
        $query = "SELECT p.*, 
                         c.nome as categoria_nome,
                         c.slug as categoria_slug,
                         u.nome_completo as vendedor_nome,
                         l.nome_loja,
                         l.logo as loja_logo,
                         l.avaliacao as loja_avaliacao
                  FROM produtos p
                  LEFT JOIN categorias c ON p.categoria_id = c.id
                  LEFT JOIN usuarios u ON p.vendedor_id = u.id
                  LEFT JOIN lojas l ON p.vendedor_id = l.vendedor_id
                  WHERE p.id = :id AND p.status = 'ativo'";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            http_response_code(404);
            echo json_encode(['error' => 'Produto não encontrado']);
            return;
        }
        
        // Obter imagens do produto
        $query = "SELECT * FROM produto_imagens WHERE produto_id = :produto_id ORDER BY principal DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':produto_id', $id);
        $stmt->execute();
        $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Obter avaliações
        $query = "SELECT a.*, u.nome_completo, u.imagem_perfil 
                  FROM avaliacoes a
                  LEFT JOIN usuarios u ON a.usuario_id = u.id
                  WHERE a.produto_id = :produto_id AND a.aprovado = TRUE
                  ORDER BY a.criado_em DESC
                  LIMIT 10";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':produto_id', $id);
        $stmt->execute();
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Incrementar visualizações
        $query = "UPDATE produtos SET visualizacoes = visualizacoes + 1 WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $response = [
            'success' => true,
            'data' => [
                'product' => $product,
                'images' => $images,
                'reviews' => $reviews
            ]
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao buscar produto: ' . $e->getMessage()]);
    }
}

// Obter categorias
function getCategories($conn) {
    try {
        $query = "SELECT id, nome, slug, icone, imagem 
                  FROM categorias 
                  WHERE ativo = TRUE 
                  ORDER BY ordem_exibicao";
        
        $stmt = $conn->prepare($query);
        $stmt->execute();
        
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $response = [
            'success' => true,
            'data' => $categories
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao buscar categorias: ' . $e->getMessage()]);
    }
}

// Obter produtos em destaque
function getFeaturedProducts($conn) {
    try {
        $limit = isset($_GET['limit']) ? min(20, max(1, intval($_GET['limit']))) : 10;
        
        $query = "SELECT p.*, 
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem_principal
                  FROM produtos p
                  WHERE p.status = 'ativo' AND p.em_destaque = TRUE
                  ORDER BY p.criado_em DESC
                  LIMIT :limit";
        
        $stmt = $conn->prepare($query);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $response = [
            'success' => true,
            'data' => $products
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao buscar produtos em destaque: ' . $e->getMessage()]);
    }
}

// Obter ofertas relâmpago
function getFlashDeals($conn) {
    try {
        $query = "SELECT p.*, 
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem_principal
                  FROM produtos p
                  WHERE p.status = 'ativo' 
                    AND p.promocao_relampago = TRUE 
                    AND p.fim_promocao > NOW()
                  ORDER BY p.fim_promocao ASC
                  LIMIT 10";
        
        $stmt = $conn->prepare($query);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $response = [
            'success' => true,
            'data' => $products
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao buscar ofertas relâmpago: ' . $e->getMessage()]);
    }
}

// Manipular requisições POST
function handlePostRequest($conn, $endpoint) {
    authenticate(); // Requer autenticação
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    switch ($endpoint) {
        case 'products':
            createProduct($conn, $data);
            break;
            
        case 'orders':
            createOrder($conn, $data);
            break;
            
        case 'reviews':
            createReview($conn, $data);
            break;
            
        case 'login':
            apiLogin($conn, $data);
            break;
            
        case 'register':
            apiRegister($conn, $data);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint não encontrado']);
            break;
    }
}

// Criar novo produto (para vendedores)
function createProduct($conn, $data) {
    try {
        // Validar dados
        $required_fields = ['nome', 'preco', 'quantidade', 'vendedor_id'];
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Campo obrigatório faltando: $field"]);
                return;
            }
        }
        
        // Gerar slug único
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['nome'])));
        $slug = $slug . '-' . uniqid();
        
        // Inserir produto
        $query = "INSERT INTO produtos (
                    nome, slug, descricao, descricao_curta, preco, 
                    preco_original, quantidade, categoria_id, vendedor_id,
                    marca, condicao, status, em_destaque, promocao_relampago
                  ) VALUES (
                    :nome, :slug, :descricao, :descricao_curta, :preco,
                    :preco_original, :quantidade, :categoria_id, :vendedor_id,
                    :marca, :condicao, :status, :em_destaque, :promocao_relampago
                  )";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':nome', $data['nome']);
        $stmt->bindParam(':slug', $slug);
        $stmt->bindParam(':descricao', $data['descricao'] ?? null);
        $stmt->bindParam(':descricao_curta', $data['descricao_curta'] ?? null);
        $stmt->bindParam(':preco', $data['preco']);
        $stmt->bindParam(':preco_original', $data['preco_original'] ?? null);
        $stmt->bindParam(':quantidade', $data['quantidade']);
        $stmt->bindParam(':categoria_id', $data['categoria_id'] ?? null);
        $stmt->bindParam(':vendedor_id', $data['vendedor_id']);
        $stmt->bindParam(':marca', $data['marca'] ?? null);
        $stmt->bindParam(':condicao', $data['condicao'] ?? 'novo');
        $stmt->bindParam(':status', $data['status'] ?? 'rascunho');
        $stmt->bindParam(':em_destaque', $data['em_destaque'] ?? false);
        $stmt->bindParam(':promocao_relampago', $data['promocao_relampago'] ?? false);
        
        if ($stmt->execute()) {
            $product_id = $conn->lastInsertId();
            
            $response = [
                'success' => true,
                'message' => 'Produto criado com sucesso',
                'data' => [
                    'product_id' => $product_id,
                    'slug' => $slug
                ]
            ];
            
            echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao criar produto']);
        }
        
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao criar produto: ' . $e->getMessage()]);
    }
}

// Criar pedido
function createOrder($conn, $data) {
    try {
        // Validar dados
        $required_fields = ['usuario_id', 'items', 'endereco_entrega', 'metodo_pagamento'];
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Campo obrigatório faltando: $field"]);
                return;
            }
        }
        
        $conn->beginTransaction();
        
        // Gerar número do pedido
        $order_number = 'API' . date('Ymd') . strtoupper(uniqid());
        
        // Agrupar itens por vendedor
        $items_by_seller = [];
        foreach ($data['items'] as $item) {
            // Verificar produto
            $query = "SELECT id, vendedor_id, preco, quantidade 
                      FROM produtos 
                      WHERE id = :produto_id AND status = 'ativo'";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':produto_id', $item['produto_id']);
            $stmt->execute();
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$product) {
                throw new Exception("Produto não encontrado: {$item['produto_id']}");
            }
            
            if ($product['quantidade'] < $item['quantidade']) {
                throw new Exception("Estoque insuficiente para produto: {$item['produto_id']}");
            }
            
            $seller_id = $product['vendedor_id'];
            if (!isset($items_by_seller[$seller_id])) {
                $items_by_seller[$seller_id] = [];
            }
            
            $items_by_seller[$seller_id][] = [
                'produto_id' => $item['produto_id'],
                'quantidade' => $item['quantidade'],
                'preco' => $product['preco']
            ];
        }
        
        // Criar pedido para cada vendedor
        $order_ids = [];
        foreach ($items_by_seller as $seller_id => $seller_items) {
            // Calcular subtotal
            $subtotal = 0;
            foreach ($seller_items as $item) {
                $subtotal += $item['quantidade'] * $item['preco'];
            }
            
            // Criar pedido
            $query = "INSERT INTO pedidos (
                        numero_pedido, usuario_id, vendedor_id, 
                        subtotal, taxa_envio, total, metodo_pagamento,
                        endereco_entrega, cidade_entrega, provincia_entrega
                      ) VALUES (
                        :numero_pedido, :usuario_id, :vendedor_id,
                        :subtotal, :taxa_envio, :total, :metodo_pagamento,
                        :endereco_entrega, :cidade_entrega, :provincia_entrega
                      )";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':numero_pedido', $order_number);
            $stmt->bindParam(':usuario_id', $data['usuario_id']);
            $stmt->bindParam(':vendedor_id', $seller_id);
            $stmt->bindParam(':subtotal', $subtotal);
            $stmt->bindParam(':taxa_envio', $data['taxa_envio'] ?? 0);
            $stmt->bindParam(':total', $subtotal); // Sem taxa de envio por vendedor
            $stmt->bindParam(':metodo_pagamento', $data['metodo_pagamento']);
            $stmt->bindParam(':endereco_entrega', $data['endereco_entrega']);
            $stmt->bindParam(':cidade_entrega', $data['cidade_entrega'] ?? '');
            $stmt->bindParam(':provincia_entrega', $data['provincia_entrega'] ?? '');
            $stmt->execute();
            
            $order_id = $conn->lastInsertId();
            $order_ids[] = $order_id;
            
            // Adicionar itens ao pedido
            foreach ($seller_items as $item) {
                $item_total = $item['quantidade'] * $item['preco'];
                
                $query = "INSERT INTO pedido_itens (
                            pedido_id, produto_id, quantidade, preco_unitario, total
                          ) VALUES (
                            :pedido_id, :produto_id, :quantidade, :preco_unitario, :total
                          )";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':pedido_id', $order_id);
                $stmt->bindParam(':produto_id', $item['produto_id']);
                $stmt->bindParam(':quantidade', $item['quantidade']);
                $stmt->bindParam(':preco_unitario', $item['preco']);
                $stmt->bindParam(':total', $item_total);
                $stmt->execute();
                
                // Atualizar estoque
                $query = "UPDATE produtos 
                         SET quantidade = quantidade - :quantidade 
                         WHERE id = :produto_id";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':quantidade', $item['quantidade']);
                $stmt->bindParam(':produto_id', $item['produto_id']);
                $stmt->execute();
            }
        }
        
        $conn->commit();
        
        $response = [
            'success' => true,
            'message' => 'Pedido criado com sucesso',
            'data' => [
                'order_number' => $order_number,
                'order_ids' => $order_ids
            ]
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } catch(Exception $e) {
        $conn->rollBack();
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// Criar avaliação
function createReview($conn, $data) {
    try {
        // Validar dados
        $required_fields = ['produto_id', 'usuario_id', 'classificacao'];
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Campo obrigatório faltando: $field"]);
                return;
            }
        }
        
        // Verificar se usuário comprou o produto
        $query = "SELECT pi.id 
                  FROM pedido_itens pi
                  JOIN pedidos p ON pi.pedido_id = p.id
                  WHERE pi.produto_id = :produto_id 
                    AND p.usuario_id = :usuario_id
                    AND p.status = 'entregue'
                  LIMIT 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':produto_id', $data['produto_id']);
        $stmt->bindParam(':usuario_id', $data['usuario_id']);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            http_response_code(403);
            echo json_encode(['error' => 'Você precisa comprar este produto para avaliá-lo']);
            return;
        }
        
        // Inserir avaliação
        $query = "INSERT INTO avaliacoes (
                    produto_id, usuario_id, classificacao, comentario
                  ) VALUES (
                    :produto_id, :usuario_id, :classificacao, :comentario
                  )";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':produto_id', $data['produto_id']);
        $stmt->bindParam(':usuario_id', $data['usuario_id']);
        $stmt->bindParam(':classificacao', $data['classificacao']);
        $stmt->bindParam(':comentario', $data['comentario'] ?? null);
        $stmt->execute();
        
        $review_id = $conn->lastInsertId();
        
        // Atualizar avaliação média do produto
        updateProductRating($conn, $data['produto_id']);
        
        $response = [
            'success' => true,
            'message' => 'Avaliação criada com sucesso',
            'data' => [
                'review_id' => $review_id
            ]
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao criar avaliação: ' . $e->getMessage()]);
    }
}

// Login via API
function apiLogin($conn, $data) {
    try {
        if (!isset($data['email']) || !isset($data['senha'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Email e senha são obrigatórios']);
            return;
        }
        
        $query = "SELECT id, nome_completo, email, senha, tipo_usuario, verificado 
                  FROM usuarios 
                  WHERE email = :email";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $data['email']);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            http_response_code(401);
            echo json_encode(['error' => 'Credenciais inválidas']);
            return;
        }
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!password_verify($data['senha'], $user['senha'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Credenciais inválidas']);
            return;
        }
        
        if (!$user['verificado']) {
            http_response_code(403);
            echo json_encode(['error' => 'Conta não verificada']);
            return;
        }
        
        // Gerar token JWT (simplificado)
        $token = generateJWT($user);
        
        $response = [
            'success' => true,
            'message' => 'Login realizado com sucesso',
            'data' => [
                'user' => [
                    'id' => $user['id'],
                    'nome' => $user['nome_completo'],
                    'email' => $user['email'],
                    'tipo' => $user['tipo_usuario']
                ],
                'token' => $token
            ]
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao realizar login: ' . $e->getMessage()]);
    }
}

// Registro via API
function apiRegister($conn, $data) {
    try {
        $required_fields = ['nome_completo', 'email', 'senha'];
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Campo obrigatório faltando: $field"]);
                return;
            }
        }
        
        // Verificar se email já existe
        $query = "SELECT id FROM usuarios WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $data['email']);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            http_response_code(409);
            echo json_encode(['error' => 'Email já registrado']);
            return;
        }
        
        // Hash da senha
        $senha_hash = password_hash($data['senha'], PASSWORD_BCRYPT);
        $tipo_usuario = $data['tipo_usuario'] ?? 'cliente';
        
        // Inserir usuário
        $query = "INSERT INTO usuarios (
                    nome_completo, email, senha, telefone, tipo_usuario
                  ) VALUES (
                    :nome_completo, :email, :senha, :telefone, :tipo_usuario
                  )";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':nome_completo', $data['nome_completo']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':senha', $senha_hash);
        $stmt->bindParam(':telefone', $data['telefone'] ?? null);
        $stmt->bindParam(':tipo_usuario', $tipo_usuario);
        $stmt->execute();
        
        $user_id = $conn->lastInsertId();
        
        // Se for vendedor, criar loja
        if ($tipo_usuario === 'vendedor') {
            $nome_loja = $data['nome_loja'] ?? $data['nome_completo'] . ' Loja';
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $nome_loja)));
            $slug = $slug . '-' . uniqid();
            
            $query = "INSERT INTO lojas (
                        vendedor_id, nome_loja, slug_loja, status
                      ) VALUES (
                        :vendedor_id, :nome_loja, :slug_loja, 'pendente'
                      )";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':vendedor_id', $user_id);
            $stmt->bindParam(':nome_loja', $nome_loja);
            $stmt->bindParam(':slug_loja', $slug);
            $stmt->execute();
        }
        
        // Gerar token
        $user = [
            'id' => $user_id,
            'nome_completo' => $data['nome_completo'],
            'email' => $data['email'],
            'tipo_usuario' => $tipo_usuario
        ];
        
        $token = generateJWT($user);
        
        $response = [
            'success' => true,
            'message' => 'Registro realizado com sucesso',
            'data' => [
                'user' => [
                    'id' => $user_id,
                    'nome' => $data['nome_completo'],
                    'email' => $data['email'],
                    'tipo' => $tipo_usuario
                ],
                'token' => $token
            ]
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao registrar: ' . $e->getMessage()]);
    }
}

// Funções auxiliares
function generateJWT($user) {
    // Implementação simplificada de JWT
    $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
    $payload = json_encode([
        'user_id' => $user['id'],
        'email' => $user['email'],
        'exp' => time() + (7 * 24 * 60 * 60) // 7 dias
    ]);
    
    $base64_header = base64_encode($header);
    $base64_payload = base64_encode($payload);
    $signature = hash_hmac('sha256', "$base64_header.$base64_payload", 'secret_key');
    
    return "$base64_header.$base64_payload.$signature";
}

function updateProductRating($conn, $product_id) {
    $query = "UPDATE produtos p
              SET avaliacao = (
                  SELECT AVG(classificacao) 
                  FROM avaliacoes 
                  WHERE produto_id = p.id AND aprovado = TRUE
              ),
              total_avaliacoes = (
                  SELECT COUNT(*) 
                  FROM avaliacoes 
                  WHERE produto_id = p.id AND aprovado = TRUE
              )
              WHERE p.id = :product_id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();
}