/**
 * Cool Feedback Manager MCP — admin scripts.
 */
(function () {
	'use strict';

	function copyText(text) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			return navigator.clipboard.writeText(text);
		}
		var ta = document.createElement('textarea');
		ta.value = text;
		ta.setAttribute('readonly', '');
		ta.style.position = 'absolute';
		ta.style.left = '-9999px';
		document.body.appendChild(ta);
		ta.select();
		try {
			document.execCommand('copy');
		} finally {
			document.body.removeChild(ta);
		}
		return Promise.resolve();
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.cfmmcp-copy-btn');
		if (!btn) {
			return;
		}
		var text = btn.getAttribute('data-copy') || '';
		copyText(text).then(function () {
			var original = btn.textContent;
			btn.classList.add('is-copied');
			btn.textContent = 'Copied';
			setTimeout(function () {
				btn.classList.remove('is-copied');
				btn.textContent = original;
			}, 1500);
		});
	});
})();
