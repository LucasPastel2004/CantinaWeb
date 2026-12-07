<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Conteúdo Parcial Reutilizável: Guia do Portal da Família (Pais e Responsáveis)
 *
 * Linguagem simples, acolhedora e prática, fiel ao fluxo atual do Portal da Família.
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

$baseUrl = $baseUrl ?? '';
$modoImpressao = !empty($modoImpressao);
$faqOpenAttr = $modoImpressao ? ' open' : '';
?>

<!-- =========================================================================
     SEÇÃO 1: PRIMEIRO ACESSO, LOGIN E CONHECENDO O PORTAL
     ========================================================================= -->
<section class="manual-section-card" id="fam-inicio" data-manual-section data-category="inicio">
    <div class="manual-section-header">
        <span class="manual-section-eyebrow">Parte 1 &bull; Começando do Zero</span>
        <h2 class="manual-section-title">Primeiro Acesso, Senha e Conhecendo o Portal</h2>
        <p class="manual-section-desc">
            Você não precisa instalar nenhum aplicativo. O Portal da Família funciona direto no navegador do seu celular ou computador.
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">1. Como ativar sua conta no Primeiro Acesso</h3>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Acesse o site da cantina e confirme que está selecionada a aba <strong>Portal da Família</strong>.</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Toque no botão <strong>Ativar Primeiro Acesso</strong> (abaixo do botão azul de entrar).</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Digite o seu <strong>CPF</strong> (o mesmo informado na matrícula da escola) e clique em avançar.</div>
            </li>
            <li>
                <span class="manual-step-num">4</span>
                <div><strong>Confirmação por e-mail:</strong> se o colégio já tiver o seu e-mail cadastrado, o sistema mostrará o endereço parcialmente oculto para você confirmar o envio. Caso ainda não tenha e-mail cadastrado, informe a <strong>matrícula</strong> e o <strong>primeiro nome do aluno</strong> junto com o seu e-mail pessoal.</div>
            </li>
            <li>
                <span class="manual-step-num">5</span>
                <div>Abra seu e-mail, copie o <strong>código de 6 dígitos</strong> enviado pelo colégio e digite na tela. <em>(Se não achar na Caixa de Entrada, confira a pasta Spam ou Lixo Eletrônico.)</em></div>
            </li>
            <li>
                <span class="manual-step-num">6</span>
                <div>Crie uma <strong>senha pessoal</strong>, marque que leu e concorda com os Termos da Cantina e finalize. Depois disso, nos próximos dias é só entrar direto com seu CPF e senha!</div>
            </li>
        </ol>

        <div class="manual-callout is-tip">
            <strong>Esqueceu a senha depois?</strong> Na tela de entrada, clique em <strong>Esqueceu a senha?</strong>, informe seu CPF, pegue o novo código de 6 dígitos no seu e-mail e cadastre uma nova senha na hora.
        </div>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">2. Conta Familiar Compartilhada (Pai e Mãe)</h3>
        <p class="manual-text">
            O pai e a mãe (ou dois responsáveis cadastrados) podem acessar com <strong>seus próprios CPFs e senhas independentes</strong>. Os dois enxergam a mesma carteira de saldo e os mesmos pedidos dos filhos — assim, se a mãe já agendou o lanche da terça-feira, o pai já vê o pedido lá e não corre o risco de agendar duas vezes sem querer.
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">3. O que tem em cada aba do menu</h3>
        <p class="manual-text">
            No computador, o menu fica em uma faixa azul escura no topo. No celular, ele fica fixo na <strong>barra inferior da tela</strong> para você tocar fácil com o polegar:
        </p>
        <div class="table-responsive">
            <table class="table-enterprise">
                <thead>
                    <tr>
                        <th class="cell-left">Aba do Menu</th>
                        <th class="cell-left">Para que serve</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="cell-left"><strong>Início</strong></td>
                        <td class="cell-left">Mostra seu saldo, os filhos vinculados à conta e atalhos rápidos para recarregar ou agendar.</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Carteira (Carteira Familiar)</strong></td>
                        <td class="cell-left">Mostra o saldo total, reservado e disponível, gera o Pix para recarga e lista suas solicitações.</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Agendar (Agendamento Semanal)</strong></td>
                        <td class="cell-left">Onde você escolhe o filho, o dia da semana e os lanches do cardápio.</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Pedidos (Meus Pedidos)</strong></td>
                        <td class="cell-left">Mostra os lanches já agendados e permite editar ou cancelar antes do horário de corte.</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Extrato (Extrato do Aluno)</strong></td>
                        <td class="cell-left">Relatório completo do que foi recarregado e consumido por cada filho, com opção de salvar em PDF.</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Alergias (Alergias &amp; Restrições)</strong></td>
                        <td class="cell-left">Onde você marca quais ingredientes seu filho não pode comer para receber avisos de segurança.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- =========================================================================
     SEÇÃO 2: COMO COLOCAR SALDO (RECARGA VIA PIX)
     ========================================================================= -->
<section class="manual-section-card" id="fam-pix" data-manual-section data-category="pix">
    <div class="manual-section-header">
        <span class="manual-section-eyebrow">Parte 2 &bull; Carteira Familiar</span>
        <h2 class="manual-section-title">Como Colocar Saldo via Pix</h2>
        <p class="manual-section-desc">
            A escola usa uma carteira única para todos os filhos da mesma família. Não há cobrança de taxas extras na recarga.
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">1. Entendendo os 3 números da sua Carteira</h3>
        <ul class="manual-bullet-list">
            <li><strong>Saldo Total em Conta:</strong> todo o dinheiro que você tem na cantina hoje.</li>
            <li><strong>Saldo Reservado:</strong> a parte que já está separada para pagar lanches que você deixou agendados para os próximos dias.</li>
            <li><strong>Saldo Livre Disponível:</strong> o valor que está livre agora para você fazer novos agendamentos. Quando ficar abaixo de <strong class="font-tabular">R$ 5,00</strong>, o portal exibe um lembrete amigável para você recarregar.</li>
        </ul>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">2. Passo a passo para recarregar via Pix</h3>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Toque em <strong>Carteira</strong> (ou no botão de <strong>Saldo</strong> no topo direito da tela).</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Escolha um dos valores sugeridos (<strong>R$ 5,00</strong>, <strong>R$ 10,00</strong>, <strong>R$ 20,00</strong> ou <strong>R$ 50,00</strong>) ou digite o valor que preferir no campo abaixo.</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Clique em <strong>Gerar Código Pix</strong>. O sistema mostra na tela o <strong>QR Code</strong>, o botão <strong>Copiar</strong> (Pix Copia e Cola) e também a <strong>Chave Pix</strong> e titular da escola.</div>
            </li>
            <li>
                <span class="manual-step-num">4</span>
                <div>Abra o aplicativo do seu banco, faça o pagamento Pix normalmente usando o QR Code, o Copia e Cola ou a chave exibida.</div>
            </li>
            <li>
                <span class="manual-step-num">5</span>
                <div><strong>Passo muito importante:</strong> volte para o site da cantina na tela da Carteira, anexe a foto ou PDF do comprovante (se quiser agilizar) e clique no botão <strong>"Já fiz o Pix"</strong>.</div>
            </li>
        </ol>

        <div class="manual-callout is-warn">
            <strong>Por que o saldo não entra no mesmo segundo?</strong> A recarga Pix passa pela conferência manual da equipe da cantina no extrato bancário da escola (para manter taxa zero para os pais). Assim que você clica em <strong>"Já fiz o Pix"</strong>, a cantina confere no aplicativo do banco e libera o saldo na hora!
        </div>
    </div>
</section>

<!-- =========================================================================
     SEÇÃO 3: AGENDAR, EDITAR E CANCELAR LANCHES
     ========================================================================= -->
<section class="manual-section-card" id="fam-agendar" data-manual-section data-category="agendar">
    <div class="manual-section-header">
        <span class="manual-section-eyebrow">Parte 3 &bull; Cardápio e Lanches</span>
        <h2 class="manual-section-title">Como Agendar, Alterar ou Cancelar Lanches</h2>
        <p class="manual-section-desc">
            Planeje a semana dos seus filhos com tranquilidade e evite filas e dinheiro trocado na mochila.
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">1. Horários importantes para lembrar</h3>
        <div class="manual-callout is-tip">
            <ul class="mb-0 ps-3">
                <li><strong>Turno da Manhã (Matutino):</strong> você pode agendar, alterar ou cancelar até as <strong class="font-tabular">08:00</strong> do mesmo dia.</li>
                <li><strong>Turno da Tarde (Vespertino):</strong> você pode agendar, alterar ou cancelar até as <strong class="font-tabular">13:30</strong> do mesmo dia.</li>
                <li><strong>Cardápio da Próxima Semana:</strong> fica liberado toda <strong>sexta-feira às <span class="font-tabular">18:00</span></strong>.</li>
            </ul>
        </div>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">2. Como agendar um lanche</h3>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Toque em <strong>Agendar</strong> no menu.</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Se você tiver mais de um filho na escola, toque no nome do filho para quem deseja escolher o lanche.</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Escolha entre <strong>Semana Corrente</strong> ou <strong>Próxima Semana</strong> e toque no dia da semana desejado (no celular, você pode deslizar os dias para o lado).</div>
            </li>
            <li>
                <span class="manual-step-num">4</span>
                <div>Navegue pelas categorias no topo ou digite o nome do alimento na pesquisa. Use os botões <strong>+</strong> e <strong>&minus;</strong> para adicionar os lanches do dia.</div>
            </li>
            <li>
                <span class="manual-step-num">5</span>
                <div>Confira o resumo do pedido e toque em <strong>Confirmar Agendamento</strong>. O valor fica reservado na sua carteira.</div>
            </li>
        </ol>
        <p class="manual-text">
            <strong>Como meu filho pega o lanche na escola?</strong> Antes do recreio, a cantina imprime as fichas de papel e entrega na sala de aula (ou organiza por turma). Na hora do intervalo, o aluno entrega a ficha no balcão da cantina e pega o lanche direto, sem fila e sem dinheiro!
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">3. Como editar ou cancelar um lanche já agendado</h3>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Entre na aba <strong>Pedidos</strong> (<em>Meus Pedidos</em>) e localize o pedido do dia.</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Se ainda estiver antes do horário de corte (<strong class="font-tabular">08:00</strong> manhã ou <strong class="font-tabular">13:30</strong> tarde), aparecerão os botões <strong>Editar</strong> e <strong>Cancelar</strong>:
                    <ul class="mt-1 mb-0">
                        <li>Ao <strong>Editar</strong>: se você trocar por um lanche mais barato, a diferença volta na hora para sua carteira; se for mais caro, desconta apenas a diferença.</li>
                        <li>Ao <strong>Cancelar</strong>: <strong class="font-tabular">100%</strong> do valor pago volta imediatamente para o seu Saldo Livre Disponível!</li>
                    </ul>
                </div>
            </li>
        </ol>
    </div>
</section>

<!-- =========================================================================
     SEÇÃO 4: ALERGIAS E RESTRIÇÕES ALIMENTARES
     ========================================================================= -->
<section class="manual-section-card" id="fam-alergias" data-manual-section data-category="alergias">
    <div class="manual-section-header">
        <span class="manual-section-eyebrow">Parte 4 &bull; Segurança Alimentar</span>
        <h2 class="manual-section-title">Como Cadastrar Alergias e Restrições</h2>
        <p class="manual-section-desc">
            O sistema ajuda a proteger seu filho tanto na hora de você escolher o lanche quanto no balcão da cantina.
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Toque na aba <strong>Alergias</strong> (<em>Alergias &amp; Restrições</em>).</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Se houver mais de um dependente, selecione o filho no topo.</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Marque os ingredientes aos quais o aluno tem alergia ou restrição (<strong>Glúten</strong>, <strong>Lactose</strong>, <strong>Amendoim</strong>, <strong>Ovos</strong>, <strong>Soja</strong>, <strong>Frutos do Mar</strong>, <strong>Nozes</strong> ou <strong>Corante Tartrazina</strong>) e clique em <strong>Salvar Restrições</strong>.</div>
            </li>
        </ol>

        <div class="manual-callout is-success">
            <strong>Proteção dupla:</strong> Sempre que você tentar agendar um alimento que tenha um ingrediente marcado na ficha do seu filho, o portal mostra um aviso em destaque na tela antes de confirmar. Além disso, o ticket impresso para a equipe da cantina também sai com um alerta bem visível!
        </div>
    </div>
</section>

<!-- =========================================================================
     SEÇÃO 5: EXTRATO DO ALUNO E MEUS DADOS
     ========================================================================= -->
<section class="manual-section-card" id="fam-conta" data-manual-section data-category="conta">
    <div class="manual-section-header">
        <span class="manual-section-eyebrow">Parte 5 &bull; Extrato e Dados</span>
        <h2 class="manual-section-title">Extrato de Consumo e Atualização de Dados</h2>
        <p class="manual-section-desc">
            Acompanhe cada centavo movimentado na conta e mantenha seu telefone e e-mail sempre em dia.
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">1. Consultar e imprimir o Extrato do Aluno</h3>
        <ul class="manual-bullet-list">
            <li>Acesse a aba <strong>Extrato</strong> (<em>Extrato do Aluno</em>).</li>
            <li>Escolha o aluno (ou deixe em branco para ver o histórico geral) e clique em buscar. As datas vêm vazias por padrão justamente para você conseguir ver todo o histórico se quiser, ou preencher <em>De / Até</em> para um mês específico.</li>
            <li>Se quiser guardar ou imprimir o extrato, clique no botão <strong>Imprimir / Salvar PDF (A4)</strong>.</li>
        </ul>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">2. Alterar telefone, e-mail ou senha</h3>
        <ul class="manual-bullet-list">
            <li>Toque no <strong>seu nome</strong> (ou bolinha com a inicial do seu nome) no canto superior direito da tela e escolha <strong>Meus Dados</strong>.</li>
            <li>Clique em <strong>Editar Dados</strong> para atualizar seu telefone/WhatsApp e e-mail de contato (o CPF é fixo para login).</li>
            <li>Na mesma tela você também encontra a opção para trocar a sua senha quando desejar.</li>
        </ul>
    </div>
</section>

<!-- =========================================================================
     SEÇÃO 6: DÚVIDAS FREQUENTES DOS PAIS
     ========================================================================= -->
<section class="manual-section-card" id="fam-duvidas" data-manual-section data-category="duvidas">
    <div class="manual-section-header">
        <span class="manual-section-eyebrow">Parte 6 &bull; Tira-Dúvidas</span>
        <h2 class="manual-section-title">Perguntas Frequentes das Famílias</h2>
        <p class="manual-section-desc">
            Toque em qualquer pergunta abaixo para ler a resposta.
        </p>
    </div>

    <div class="manual-faq-list">
        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Já fiz o pagamento do Pix no meu banco, mas o saldo ainda não apareceu. O que faço?</summary>
            <div class="manual-faq-body">
                Verifique na tela <strong>Carteira</strong> se você chegou a clicar no botão <strong>"Já fiz o Pix"</strong> depois de pagar. Se ainda não clicou, clique nele agora (pode anexar o comprovante para agilizar). Após esse aviso, a equipe da cantina confere no extrato bancário da escola e aprova a liberação do saldo.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>O código de 6 dígitos do Primeiro Acesso não chegou. Onde procurar?</summary>
            <div class="manual-faq-body">
                O código é enviado para o seu <strong>e-mail</strong> (não por WhatsApp). Confira primeiro a pasta de <strong>Spam / Lixo Eletrônico / Promoções</strong>. Se o e-mail exibido parcialmente na tela não for mais o seu ou não houver e-mail nem matrícula vinculada, procure a secretaria da escola para atualizar seu cadastro.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Por que o botão "Próxima Semana" está bloqueado no agendamento?</summary>
            <div class="manual-faq-body">
                O cardápio da próxima semana abre sempre na <strong>sexta-feira às <span class="font-tabular">18:00</span></strong>. Antes desse horário você consegue agendar normalmente os dias restantes da semana atual.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Passou das 08:00 (ou 13:30) e não consigo mais cancelar ou alterar o lanche de hoje.</summary>
            <div class="manual-faq-body">
                Às <strong class="font-tabular">08:00</strong> (manhã) e <strong class="font-tabular">13:30</strong> (tarde) ocorre o corte automático do turno: os pedidos são enviados imediatamente para o fornecedor e para o preparo na cantina, por isso não podem mais ser alterados pelo portal após esse horário.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Meu filho faltou à aula hoje e eu já tinha agendado o lanche. O que acontece?</summary>
            <div class="manual-faq-body">
                Como o alimento já foi produzido/separado após o horário de corte, o pedido permanece faturado normalmente. Caso a escola suspenda as aulas no calendário oficial (ou em emergência), a equipe cancela o dia letivo e devolve o valor integral automaticamente para sua carteira.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Tenho dois ou mais filhos na escola. Preciso fazer uma recarga Pix para cada um?</summary>
            <div class="manual-faq-body">
                Não! A carteira é <strong>familiar e compartilhada</strong>. Basta fazer uma única recarga Pix na sua conta e usar o mesmo saldo para agendar os lanches de todos os filhos vinculados ao seu CPF.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Como meu filho retira o lanche na cantina se ele é pequeno e não tem celular?</summary>
            <div class="manual-faq-body">
                Ele não precisa de celular nem de dinheiro! A cantina imprime os tickets de papel separados por turma antes do intervalo. A criança entrega a fichinha no balcão na hora do recreio e recebe o lanche na hora.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Qual a diferença entre "Saldo Total", "Saldo Reservado" e "Saldo Livre Disponível"?</summary>
            <div class="manual-faq-body">
                Imagine que você colocou R$ 50,00 na carteira (<strong>Saldo Total</strong>) e já deixou agendado R$ 18,00 de lanches para quinta e sexta-feira (<strong>Saldo Reservado</strong>). O seu <strong>Saldo Livre Disponível</strong> será de R$ 32,00 para fazer novos pedidos. Se cancelar algum lanche antes do corte, o valor sai do reservado e volta para o disponível.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Apareceu um aviso dizendo que a conta está suspensa por pendência ou estorno (MED). Como resolver?</summary>
            <div class="manual-faq-body">
                Isso acontece quando algum pagamento Pix sofreu estorno/contestação no banco depois de o saldo já ter sido consumido, deixando a conta negativa. Entre em contato diretamente com a equipe da cantina ou administração da escola para regularizar o valor e liberar os agendamentos novamente.
            </div>
        </details>
    </div>
</section>
