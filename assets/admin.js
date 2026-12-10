/* Marvlus AI Growth Engine: Copy and Show/Hide buttons */
(function () {
    document.addEventListener('click', function (e) {
        var copyBtn = e.target.closest('[data-mv-copy]');
        if (copyBtn) {
            var el = document.getElementById(copyBtn.getAttribute('data-mv-copy'));
            if (!el) return;
            var text = el.textContent.trim();
            var label = copyBtn.textContent;
            var done = function () {
                copyBtn.textContent = copyBtn.getAttribute('data-done') || 'Copied';
                setTimeout(function () { copyBtn.textContent = label; }, 1600);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done);
            } else {
                var range = document.createRange();
                range.selectNodeContents(el);
                var sel = window.getSelection();
                sel.removeAllRanges();
                sel.addRange(range);
                try { document.execCommand('copy'); done(); } catch (err) {}
                sel.removeAllRanges();
            }
            return;
        }

        var toggleBtn = e.target.closest('[data-mv-toggle]');
        if (toggleBtn) {
            var input = document.getElementById(toggleBtn.getAttribute('data-mv-toggle'));
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggleBtn.textContent = toggleBtn.getAttribute(show ? 'data-hide' : 'data-show');
        }
    });
})();
