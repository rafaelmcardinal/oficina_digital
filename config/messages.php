<?php

return [
    // Generic
    'success'               => 'Ação concluída com sucesso.',
    'error'                 => 'Ocorreu um erro ao processar o pedido.',
    'form.invalid'          => 'Existem erros no formulário.',
    'form.empty'            => 'Campos obrigatórios vazios',
    'form.empty_specify'    => 'Campos obrigatórios :campos vazios',
    'server.error'          => 'Ocorreu um erro inesperado. Tente novamente.',
    'missing_params'        => 'Faltam parâmetros para processar pedido.',
    'not_found'             => 'Recurso não encontrado',

    //Auth
    'auth.required'        => 'Necessário realizar login!',
    'auth.not_authorized'  => 'Não tem acesso para aceder a este recurso',
    
    //Cliente
    'cliente.created' => 'Cliente criado com sucesso!',
    'cliente.create_error' => 'Ocorreu um erro inesperado ao criar o cliente. Tente novamente.',
    'cliente.email_invalid' => 'Email inválido!',
    'cliente.email_duplicate' => 'Email já é usado em outro cliente!',
    'cliente.telemovel_duplicate' => 'Telemóvel já é usado em outro cliente!',

    'cliente.updated' => 'Cliente atualizado com sucesso!',
    'cliente.update_not_authrorized' => 'Não tem acesso a editar este cliente',

    'cliente.deleted' => 'Cliente :nome eliminado com sucesso!',
    'cliente.delete_error' => 'Ocorreu um erro inesperado ao eliminar o cliente. Tente novamente.',
    'cliente.delete_not_authorized' => 'Não tem acesso a eliminar este cliente',
    'cliente.unauthorized' => 'Não tem permissão para aceder ao cliente :id.',


    //Veiculo
    'veiculo.deleted' => 'Veículo :nome eliminado com sucesso!',
    'veiculo.delete_error' => 'Ocorreu um erro inesperado ao eliminar o veículo. Tente novamente.',
    'veiculo.delete_not_authorized' => 'Não tem acesso a eliminar este veículo',
    'veiculo.create_not_authorized' => 'Não tem acesso a criar novos veículos',
    'veiculo.created' => 'Veículo criado com sucesso!',
    'veiculo.create_error' => 'Ocorreu um erro inesperado ao criar o veículo. Tente novamente.',
    'veiculo.invalid_vin' => 'VIN inválido — deve ter exatamente 17 caracteres.',
    'veiculo.invalid_matricula' => 'Matrícula inválida — deve ter 6 ou 8 caracteres.',
    'veiculo.duplicate_matricula' => 'Matrícula duplicada — já existe um veículo com esta matrícula.',

    'veiculo.duplicate_vin' => 'Vin duplicado — já existe um veículo com este Vin.',
    'veiculo.invalid_ano' => 'Ano inválido — insira um número válido.',
    'veiculo.updated' => 'Veículo editado com sucesso!',
    'veiculo.update_not_authorized' => 'Não tem acesso a editar este veículo',
    'veiculo.not_found_cliente' => 'Nenhum veículo encontrado para este cliente.',
    'veiculo.not_found_vin' => 'Nenhum veículo encontrado com este VIN.',
    'veiculo.not_found_matricula' => 'Nenhum veículo encontrado com esta matrícula.',
    'veiculo.search_vin_min_length' => 'Digite pelo menos 3 caracteres para pesquisar por VIN.',
    'veiculo.search_matricula_min_length' => 'Digite pelo menos 2 caracteres para pesquisar por matrícula.',

    //Caso
    'caso.created' => 'Caso de reparação criado com sucesso!',
    'caso.create_error' => 'Ocorreu um erro inesperado ao criar o caso. Tente novamente.',
    'caso.updated' => 'Caso de reparação atualizado com sucesso!',
    'caso.update_error' => 'Ocorreu um erro inesperado ao atualizar o caso. Tente novamente.',
    'caso.update_not_authorized' => 'Não tem acesso a editar este caso',
    'caso.view_not_authorized' => 'Não tem acesso a visualizar este caso',
    'caso.not_found' => 'Caso de reparação não encontrado.',
    'caso.deleted' => 'Caso de reparação :descricao eliminado com sucesso!',
    'caso.delete_error' => 'Ocorreu um erro inesperado ao eliminar o caso. Tente novamente.',
    'caso.delete_not_authorized' => 'Não tem acesso a eliminar este caso',
    'caso.delete_outsource_blocked' => 'Não é possível eliminar este caso pois contém serviços de outsource.',
    'caso.cannot_cancel_with_pending_outsource' => 'Não é possível cancelar este caso enquanto existir um serviço outsource em andamento com caso já iniciado.',
    'caso.cannot_terminal_with_pending_services' => 'Não é possível fechar este caso enquanto existirem serviços não concluídos.',
    'caso.invalid_cliente_veiculo_association' => 'O veículo selecionado não está associado ao cliente escolhido.',
    'caso.active_vehicle_conflict' => 'Já existe um caso de reparação ativo para este veículo.',

    'caso.transition_success' => 'Estado do caso alterado com sucesso!',
    'form.id_not_provided' => 'ID não fornecido.',

    //Servico
    'servico.created' => 'Serviço criado com sucesso!',
    'servico.create_error' => 'Ocorreu um erro inesperado ao criar o serviço. Tente novamente.',
    'servico.updated' => 'Serviço :descricao atualizado com sucesso!',
    'servico.update_error' => 'Ocorreu um erro inesperado ao atualizar o serviço. Tente novamente.',
    'servico.update_not_authorized' => 'Não tem acesso a editar este serviço',
    'servico.store_not_authorized' => 'Não tem acesso a adicionar serviços a este caso',
    'servico.not_found' => 'Serviço não encontrado.',
    'servico.deleted' => 'Serviço :descricao eliminado com sucesso!',
    'servico.delete_error' => 'Ocorreu um erro inesperado ao eliminar o serviço. Tente novamente.',
    'servico.delete_not_authorized' => 'Não tem acesso a eliminar este serviço',
    'servico.transition_success' => 'Estado do serviço alterado com sucesso!',
    'servico.cannot_cancel_outsource_initiated' => 'Não é possível terminar um serviço outsource cujo caso de reparação já foi iniciado.',

    //Estado
    'estado.transition_not_allowed' => 'Transição de estado não permitida de ":estado_atual" para ":estado_novo".',
    
    // Transições
    'invalid_entity' => 'Tipo de entidade inválido.',

];
