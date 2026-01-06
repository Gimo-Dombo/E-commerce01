<?php
// includes/send_service_message.php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json');

// Verificar se o usuário está logado
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    echo json_encode([
        'success' => false,
        'message' => 'Faça login para enviar mensagens.'
    ]);
    exit;
}

// Verificar se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Método não permitido.'
    ]);
    exit;
}

// Obter dados da requisição
$data = json_decode(file_get_contents('php://input'), true);

// Validar dados
$required_fields = ['service_id', 'subject', 'message'];
foreach ($required_fields as $field) {
    if (empty($data[$field])) {
        echo json_encode([
            'success' => false,
            'message' => "O campo '$field' é obrigatório."
        ]);
        exit;
    }
}

$service_id = intval($data['service_id']);
$subject = trim($data['subject']);
$message = trim($data['message']);
$preferred_date = !empty($data['preferred_date']) ? $data['preferred_date'] : null;
$budget = !empty($data['budget']) && is_numeric($data['budget']) ? floatval($data['budget']) : null;

// Obter ID do usuário logado
$user_id = $_SESSION['user_id'];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    if (!$conn) {
        throw new Exception('Erro de conexão com o banco de dados.');
    }
    
    // Verificar se o serviço existe e está ativo
    $stmt = $conn->prepare("
        SELECT s.id, s.vendedor_id, s.titulo, u.nome_completo as vendedor_nome
        FROM servicos s
        JOIN usuarios u ON s.vendedor_id = u.id
        WHERE s.id = :service_id AND s.status = 'ativo'
    ");
    $stmt->bindParam(':service_id', $service_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$service) {
        echo json_encode([
            'success' => false,
            'message' => 'Serviço não encontrado ou indisponível.'
        ]);
        exit;
    }
    
    $vendedor_id = $service['vendedor_id'];
    $service_title = $service['titulo'];
    $vendedor_nome = $service['vendedor_nome'];
    
    // Verificar se o usuário não está tentando enviar mensagem para si mesmo
    if ($user_id == $vendedor_id) {
        echo json_encode([
            'success' => false,
            'message' => 'Você não pode enviar mensagem para você mesmo.'
        ]);
        exit;
    }
    
    // Verificar se já existe uma conversa sobre este serviço
    $stmt = $conn->prepare("
        SELECT id FROM conversas 
        WHERE servico_id = :service_id 
        AND usuario_id = :usuario_id 
        AND vendedor_id = :vendedor_id
        LIMIT 1
    ");
    $stmt->bindParam(':service_id', $service_id, PDO::PARAM_INT);
    $stmt->bindParam(':usuario_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':vendedor_id', $vendedor_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $existing_conversation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing_conversation) {
        $conversa_id = $existing_conversation['id'];
        
        // Atualizar última mensagem
        $stmt = $conn->prepare("
            UPDATE conversas 
            SET ultima_mensagem = :subject,
                atualizado_em = NOW()
            WHERE id = :conversa_id
        ");
        $stmt->bindParam(':subject', $subject);
        $stmt->bindParam(':conversa_id', $conversa_id, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        // Criar nova conversa
        $stmt = $conn->prepare("
            INSERT INTO conversas (
                servico_id, 
                usuario_id, 
                vendedor_id, 
                titulo, 
                ultima_mensagem,
                criado_em,
                atualizado_em
            ) VALUES (
                :service_id,
                :usuario_id,
                :vendedor_id,
                :titulo,
                :ultima_mensagem,
                NOW(),
                NOW()
            )
        ");
        
        $conversa_title = "Serviço: " . $service_title;
        
        $stmt->bindParam(':service_id', $service_id, PDO::PARAM_INT);
        $stmt->bindParam(':usuario_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':vendedor_id', $vendedor_id, PDO::PARAM_INT);
        $stmt->bindParam(':titulo', $conversa_title);
        $stmt->bindParam(':ultima_mensagem', $subject);
        $stmt->execute();
        
        $conversa_id = $conn->lastInsertId();
    }
    
    // Inserir a mensagem
    $stmt = $conn->prepare("
        INSERT INTO mensagens (
            conversa_id,
            remetente_id,
            destinatario_id,
            conteudo,
            servico_id,
            tipo,
            orcamento,
            data_preferencial,
            criado_em
        ) VALUES (
            :conversa_id,
            :remetente_id,
            :destinatario_id,
            :conteudo,
            :servico_id,
            :tipo,
            :orcamento,
            :data_preferencial,
            NOW()
        )
    ");
    
    $tipo = 'servico';
    
    $stmt->bindParam(':conversa_id', $conversa_id, PDO::PARAM_INT);
    $stmt->bindParam(':remetente_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':destinatario_id', $vendedor_id, PDO::PARAM_INT);
    $stmt->bindParam(':conteudo', $message);
    $stmt->bindParam(':servico_id', $service_id, PDO::PARAM_INT);
    $stmt->bindParam(':tipo', $tipo);
    $stmt->bindParam(':orcamento', $budget);
    $stmt->bindParam(':data_preferencial', $preferred_date);
    $stmt->execute();
    
    $mensagem_id = $conn->lastInsertId();
    
    // Registrar notificação para o vendedor
    $stmt = $conn->prepare("
        INSERT INTO notificacoes (
            usuario_id,
            tipo,
            titulo,
            mensagem,
            link,
            lida,
            criado_em
        ) VALUES (
            :usuario_id,
            :tipo,
            :titulo,
            :mensagem,
            :link,
            FALSE,
            NOW()
        )
    ");
    
    $notificacao_titulo = "Nova mensagem sobre seu serviço";
    $notificacao_mensagem = "Você recebeu uma nova mensagem sobre o serviço: " . $service_title;
    $notificacao_link = "/chat.php?conversa=" . $conversa_id;
    $notificacao_tipo = "mensagem_servico";
    
    $stmt->bindParam(':usuario_id', $vendedor_id, PDO::PARAM_INT);
    $stmt->bindParam(':tipo', $notificacao_tipo);
    $stmt->bindParam(':titulo', $notificacao_titulo);
    $stmt->bindParam(':mensagem', $notificacao_mensagem);
    $stmt->bindParam(':link', $notificacao_link);
    $stmt->execute();
    
    // Incrementar contador de mensagens não lidas
    $stmt = $conn->prepare("
        UPDATE usuarios 
        SET mensagens_nao_lidas = mensagens_nao_lidas + 1 
        WHERE id = :vendedor_id
    ");
    $stmt->bindParam(':vendedor_id', $vendedor_id, PDO::PARAM_INT);
    $stmt->execute();
    
    // Enviar email de notificação (opcional)
    $this->enviarEmailNotificacao($vendedor_id, $service_title, $subject);
    
    echo json_encode([
        'success' => true,
        'message' => 'Mensagem enviada com sucesso!',
        'conversa_id' => $conversa_id,
        'redirect' => '/chat.php?conversa=' . $conversa_id
    ]);
    
} catch (Exception $e) {
    error_log("Erro ao enviar mensagem de serviço: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao enviar mensagem. Tente novamente.'
    ]);
}

// Função para enviar email de notificação
function enviarEmailNotificacao($vendedor_id, $service_title, $subject) {
    try {
        // Buscar email do vendedor
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT email, nome_completo FROM usuarios WHERE id = :id");
        $stmt->bindParam(':id', $vendedor_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $vendedor = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($vendedor && !empty($vendedor['email'])) {
            $to = $vendedor['email'];
            $name = $vendedor['nome_completo'];
            $service_name = $service_title;
            
            // Configurar email
            $mail_subject = "Nova mensagem sobre seu serviço: " . $service_name;
            $mail_message = "
                <html>
                <head>
                    <title>Nova Mensagem - Xhalunga Inc.</title>
                </head>
                <body style='font-family: Arial, sans-serif;'>
                    <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                        <h2 style='color: #2196F3;'>Nova Mensagem sobre Seu Serviço</h2>
                        
                        <p>Olá {$name},</p>
                        
                        <p>Você recebeu uma nova mensagem sobre o seu serviço:</p>
                        
                        <div style='background: #f5f5f5; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                            <h3 style='margin: 0 0 10px 0;'>{$service_name}</h3>
                            <p style='margin: 0;'><strong>Assunto:</strong> {$subject}</p>
                        </div>
                        
                        <p>Acesse sua conta para visualizar a mensagem completa e responder ao cliente.</p>
                        
                        <a href='https://xhalunga.com/chat.php' 
                           style='display: inline-block; padding: 10px 20px; background: #2196F3; color: white; text-decoration: none; border-radius: 5px;'>
                            Ver Mensagem
                        </a>
                        
                        <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0;'>
                        
                        <p style='font-size: 12px; color: #666;'>
                            Esta é uma mensagem automática. Por favor, não responda este email.
                        </p>
                    </div>
                </body>
                </html>
            ";
            
            // Headers do email
            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
            $headers .= "From: Xhalunga Inc. <nao-responder@xhalunga.com>" . "\r\n";
            $headers .= "Reply-To: suporte@xhalunga.com" . "\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion();
            
            // Enviar email
            mail($to, $mail_subject, $mail_message, $headers);
        }
        
    } catch (Exception $e) {
        error_log("Erro ao enviar email de notificação: " . $e->getMessage());
    }
}
?>