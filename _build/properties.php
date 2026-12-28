<?php

$properties = [
    'tplAjax' => 'ajaxLogin3Tpl',
    'tplModal' => 'ajaxLogin3ModalTpl',
    'loginTpl' => 'ajaxLogin3FormTpl',
    'registerTpl' => 'ajaxLogin3RegisterFormTpl',
    'registeredTpl' => 'ajaxLogin3RegisteredTpl',
    'tpl' => 'ajaxLogin3ForgotFormTpl',
    'sentTpl' => 'ajaxLogin3ForgotPassSentTpl',
    'errTpl' => 'ajaxLogin3ErrTpl',
    'emailTpl' => 'ajaxLogin3ForgotPassEmailTpl',
    'activationEmailTpl' => 'ajaxLogin3ActivateEmailTpl',
    'validate' => 'nospam:blank,username:required:minLength=^3^,fullname:required,email:required:email,'
        . 'password:required:minLength=^8^,password_confirm:password_confirm=^password^',
    'frontendJs' => 'components/ajaxlogin3/js/web/ajaxlogin3.js',
    'frontendCss' => 'components/ajaxlogin3/css/web/ajaxlogin3.css',
    'loginResourceId' => '',
    'logoutResourceId' => '',
    'submittedResourceId' => '',
    'activationResourceId' => '',
    'resetResourceId' => '',
];

$result = [];
foreach ($properties as $name => $value) {
    $result[] = [
        'name' => $name,
        'desc' => 'ajaxlogin3_prop_' . $name,
        'type' => substr($name, -10) === 'ResourceId' ? 'numberfield' : 'textfield',
        'options' => '',
        'value' => $value,
        'lexicon' => 'ajaxlogin3:properties',
    ];
}

return $result;
