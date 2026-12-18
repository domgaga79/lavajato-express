document.addEventListener('click', function (event) {
    const toggle = event.target.closest('[data-toggle-sidebar]');
    if (toggle) {
        document.body.classList.toggle('sidebar-open');
    }

    const confirmButton = event.target.closest('[data-confirm]');
    if (confirmButton) {
        const message = confirmButton.getAttribute('data-confirm') || 'Confirmar ação?';
        if (!window.confirm(message)) {
            event.preventDefault();
        }
    }
});

document.querySelectorAll('[data-money]').forEach(function (input) {
    input.addEventListener('blur', function () {
        let value = String(input.value || '').replace(/[^0-9,.-]/g, '').replace(',', '.');
        let number = Number.parseFloat(value);
        if (!Number.isFinite(number)) number = 0;
        input.value = number.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    });
});

function atualizarTotalNovaOS() {
    const checks = document.querySelectorAll('[data-servico-check]');
    let total = 0;
    checks.forEach(function (check) {
        const row = check.closest('[data-servico-row]');
        const qty = row ? row.querySelector('[data-servico-qty]') : null;
        const preco = Number.parseFloat(check.dataset.preco || '0');
        const quantidade = qty ? Math.max(1, Number.parseInt(qty.value || '1', 10)) : 1;
        if (check.checked) total += preco * quantidade;
    });
    const descontoInput = document.querySelector('[data-desconto-os]');
    let desconto = 0;
    if (descontoInput) {
        desconto = Number.parseFloat(String(descontoInput.value || '').replace('.', '').replace(',', '.')) || 0;
    }
    const totalFinal = Math.max(0, total - desconto);
    const target = document.querySelector('[data-total-os]');
    if (target) target.textContent = totalFinal.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

document.querySelectorAll('[data-servico-check], [data-servico-qty], [data-desconto-os]').forEach(function (el) {
    el.addEventListener('change', atualizarTotalNovaOS);
    el.addEventListener('input', atualizarTotalNovaOS);
});
atualizarTotalNovaOS();

const clienteSelect = document.querySelector('select[name="cliente_id"]');
const veiculoSelect = document.querySelector('select[name="veiculo_id"]');
if (clienteSelect && veiculoSelect) {
    const filtrarVeiculos = function () {
        const clienteId = clienteSelect.value;
        Array.from(veiculoSelect.options).forEach(function (option) {
            if (!option.value) {
                option.hidden = false;
                return;
            }
            const pertence = !clienteId || option.dataset.cliente === clienteId;
            option.hidden = !pertence;
            if (!pertence && option.selected) option.selected = false;
        });
    };
    clienteSelect.addEventListener('change', filtrarVeiculos);
    filtrarVeiculos();
}
