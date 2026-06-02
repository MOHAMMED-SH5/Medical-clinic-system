
<!-- Chatbot Widget -->
<?php if (isLoggedIn() && ($_SESSION['role'] ?? '') === 'patient'): ?>
<div id="chatWidget" style="position:fixed;bottom:24px;<?= $DIR==='rtl'?'left':'right' ?>:24px;z-index:9999;">
    <button id="chatToggle" title="<?= t('ai_assistant') ?>"
            style="width:58px;height:58px;border-radius:50%;background:linear-gradient(135deg,#0ea5e9,#10b981);color:#fff;border:none;cursor:pointer;box-shadow:0 4px 16px rgba(0,0,0,.25);font-size:1.5rem;transition:all .2s;">
        <i class="bi bi-robot"></i>
    </button>
    <div id="chatBox" class="d-none"
         style="width:330px;background:#eef1f6;border-radius:18px;box-shadow:6px 6px 20px #c5cad3,-4px -4px 12px #fff;position:absolute;bottom:70px;<?= $DIR==='rtl'?'left':'right' ?>:0;">
        <!-- Header -->
        <div style="background:linear-gradient(135deg,#0ea5e9,#10b981);padding:1rem 1.2rem;border-radius:18px 18px 0 0;color:#fff;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <i class="bi bi-robot me-2"></i><strong><?= t('ai_assistant') ?></strong>
                <div style="font-size:.74rem;opacity:.85;"><?= t('app_name') ?></div>
            </div>
            <button onclick="document.getElementById('chatBox').classList.add('d-none')"
                    style="background:none;border:none;color:#fff;font-size:1.2rem;cursor:pointer;opacity:.8;">✕</button>
        </div>
        <!-- Messages -->
        <div id="chatMessages"
             style="height:270px;overflow-y:auto;padding:1rem;display:flex;flex-direction:column;gap:.6rem;"></div>
        <!-- Input -->
        <div style="padding:.75rem;border-top:1px solid #d1d9e6;display:flex;gap:.5rem;">
            <input id="chatInput" type="text" placeholder="<?= t('chatbot_placeholder') ?>"
                   style="flex:1;background:#eef1f6;border:none;border-radius:12px;box-shadow:inset 4px 4px 8px #c5cad3,inset -4px -4px 8px #fff;padding:.55rem .9rem;font-size:.84rem;color:#334155;outline:none;">
            <button id="chatSend"
                    style="background:linear-gradient(135deg,#0ea5e9,#10b981);color:#fff;border:none;border-radius:12px;padding:.5rem .9rem;cursor:pointer;font-size:1rem;">
                <i class="bi bi-send<?= $DIR==='rtl'?'-fill':'' ?>"></i>
            </button>
        </div>
    </div>
</div>

<script>
const _lang       = '<?= $LANG ?>';
const _dir        = '<?= $DIR ?>';
const chatToggle  = document.getElementById('chatToggle');
const chatBox     = document.getElementById('chatBox');
const chatInput   = document.getElementById('chatInput');
const chatSend    = document.getElementById('chatSend');
const chatMsgs    = document.getElementById('chatMessages');
let   chatOpen    = false;

chatToggle.onclick = () => {
    chatOpen = !chatOpen;
    chatBox.classList.toggle('d-none', !chatOpen);
    if (chatOpen && chatMsgs.children.length === 0) {
        addMsg('<?= addslashes(t('chatbot_greeting')) ?>', false);
    }
};

function addMsg(text, fromUser = false) {
    const div = document.createElement('div');
    div.innerHTML = text;
    const align = fromUser ? (_dir === 'rtl' ? 'flex-start' : 'flex-end') : (_dir === 'rtl' ? 'flex-end' : 'flex-start');
    div.style.cssText = `padding:.6rem 1rem;border-radius:14px;font-size:.83rem;max-width:82%;align-self:${align};word-break:break-word;` +
        (fromUser
            ? 'background:linear-gradient(135deg,#0ea5e9,#38bdf8);color:#fff;'
            : 'background:#fff;box-shadow:2px 2px 8px #c5cad3;color:#334155;');
    chatMsgs.appendChild(div);
    chatMsgs.scrollTop = chatMsgs.scrollHeight;
}

function showTyping() {
    const div = document.createElement('div');
    div.id = 'typing';
    div.innerHTML = '<i class="bi bi-three-dots" style="font-size:1.3rem;animation:blink 1s infinite;"></i>';
    div.style.cssText = 'padding:.5rem 1rem;background:#fff;border-radius:14px;align-self:flex-start;box-shadow:2px 2px 8px #c5cad3;color:#94a3b8;';
    chatMsgs.appendChild(div);
    chatMsgs.scrollTop = chatMsgs.scrollHeight;
}

async function sendMessage() {
    const msg = chatInput.value.trim();
    if (!msg) return;
    addMsg(msg, true);
    chatInput.value = '';
    showTyping();
    try {
        const res  = await fetch('/smart-clicnk/api/chatbot.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'message=' + encodeURIComponent(msg) + '&lang=' + _lang
        });
        const data = await res.json();
        const typing = document.getElementById('typing');
        if (typing) typing.remove();
        addMsg(data.reply);
    } catch(e) {
        const typing = document.getElementById('typing');
        if (typing) typing.remove();
        addMsg(_lang === 'ar' ? 'عذراً، حدث خطأ.' : 'Sorry, an error occurred.');
    }
}

chatSend.onclick  = sendMessage;
chatInput.onkeydown = e => { if (e.key === 'Enter') sendMessage(); };
</script>
<style>
@keyframes blink { 0%,100%{opacity:.3} 50%{opacity:1} }
</style>
<?php endif; ?>

<footer class="text-center py-3 mt-auto" style="color:#94a3b8;font-size:.85rem;">
    <?= sprintf(t('footer_copy'), date('Y')) ?>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
