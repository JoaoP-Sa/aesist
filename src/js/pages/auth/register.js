$('#name, #email, #password, #confirmPassword').on('input', function() {
    let blockSubmit = false;

    const tooltip = new bootstrap.Tooltip(document.getElementById('tooltipDiv'));
    
    //o remove abaixo foi para corrigir um bug onde o tooltip nao sumia da tela ao habilitar o botao
    $('.tooltip').remove();

    tooltip.disable();


    const nameVal = $('#name').val();
    const emailVal = $('#email').val();
    const passwordVal = $('#password').val();
    const confirmPasswordVal = $('#confirmPassword').val();

    const fieldsValues = [nameVal, emailVal, passwordVal, confirmPasswordVal];

    if (passwordVal && passwordVal === confirmPasswordVal) {
        fieldsValues.forEach((item) => {
            if (!item) {
                blockSubmit = true;
                 tooltip.enable();
            }
        });

        $('#submitBtn').attr('disabled', blockSubmit);
        return;
    }

    blockSubmit = true;

    $('#submitBtn').attr('disabled', blockSubmit);
    tooltip.enable();
});

$('#password, #confirmPassword').on('input', function() {
    $('.password-conditions').addClass('text-danger');
    $('.password-conditions .condition-icon').addClass('fa-circle-xmark');

    $('.password-conditions').removeClass('text-success');
    $('.password-conditions .condition-icon').removeClass('fa-circle-check');

    const passwordVal = $('#password').val();
    const confirmPasswordVal = $('#confirmPassword').val();

    const regexConditions = [
        {id: 'oneUpperLetter', regex: /[A-Z]/},
        {id: 'oneLowerLetter', regex: /[a-z]/}, 
        {id: 'oneNumber', regex: /[0-9]/},
        {id: 'oneSpecialCharacter', regex: /[^a-zA-Z0-9]/}
    ];

    if (passwordVal === confirmPasswordVal) {
        changeConditionItemIfItAttended('samePasswords');
    }

    if (passwordVal.length >= 8) {
        changeConditionItemIfItAttended('characterLength');
    }

    regexConditions.forEach((item) => {
        if (passwordVal.match(item.regex)) {
            changeConditionItemIfItAttended(item.id);
        }
    });
});

function changeConditionItemIfItAttended(conditionItemID) {
    $(`#${conditionItemID}`).removeClass('text-danger');
    $(`#${conditionItemID}`).addClass('text-success');

    $(`#${conditionItemID} .condition-icon`).removeClass('fa-circle-xmark');
    $(`#${conditionItemID} .condition-icon`).addClass('fa-circle-check');
}

$(window).on('submit', function(e) {
    e.preventDefault();

    const data = {
        name: $('#name').val(),
        email: $('#email').val(),
        password: $('#password').val(),
        confirm_password: $('#confirmPassword').val()
    };

    $.ajax({
        type: 'POST',
        url: `${location.origin}${$('#createURL').val()}`,
        data,
        success: function(response) {
            Swal.fire({
                icon: 'success',
                title: response,
                html: `<p>O usuário foi cadastrado no sistema. Agora será possível efetuar
                        o login com email e senha registrados neste formulário.</p>`
            }).then(function() {
                location.href = location.origin;
            });
        },
        error: function(response) {
            const messages = response.responseJSON;
            const messagesList = messages.map((item) => (`<li class="mt-2" style="font-size: .9rem;">${item}</li>`)).join('');

            Swal.fire({
                icon: 'error',
                title: 'Ocorreu um Erro Ao Tentar Efetuar o Cadastro',
                html: `<p class="text-start">Não foi possível efetuar o cadastro pelos seguintes 
                        motivos:</p> <ul class="text-start mt-4 text-secondary">${messagesList}</ul>`
            });
        }
    });
});