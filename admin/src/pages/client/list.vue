<script setup>
    const headers = [
        {
            title: 'ID',
            key: 'id',
        },
        {
            title: 'Nombre Completo',
            key: 'full_name',
        },
        {
            title: 'Tipo Cliente',
            key: 'type_client',
        },
        {
            title: 'Documento',
            key: 'n_document',
        },
        // {
        //     title: 'Sucursal',
        //     key: 'sucursale',
        // },
        {
            title: 'Correo',
            key: 'email',
        },
        {
            title: 'Telefono',
            key: 'phone',
        },
        {
            title: 'Ubigeo',
            key: 'region',
        },
        {
            title: 'Estado',
            key: 'state',
        },
        {
            title: 'Acciones',
            key: 'action',
        },
    ]
    const isClientFinalAddDialogVisible = ref(false);
    const isClientCompanyAddDialogVisible = ref(false);
    const isClientEditDialogVisible = ref(false);
    const isClientDeleteDialogVisible = ref(false);
    const isClientTypesDialogVisible = ref(false);

    const clientTypes = ref([
        { id: 1, name: 'Cliente Final', description: 'Persona natural / consumidor final' },
        { id: 2, name: 'Cliente Empresa', description: 'Empresa o persona jurídica' },
    ]);
    const newTypeName = ref('');
    const newTypeDesc = ref('');
    const editingTypeId = ref(null);
    const savingType = ref(false);
    const typeError = ref('');

    const loadClientTypes = async () => {
        try {
            const resp = await $api('client-types', { method: 'GET' });
            if (Array.isArray(resp.client_types) && resp.client_types.length) {
                clientTypes.value = resp.client_types;
            }
        } catch (err) {
            console.error(err);
        }
    };

    const getClientTypeName = (typeId) => {
        const found = clientTypes.value.find(t => Number(t.id) === Number(typeId));
        if (found) return found.name;
        if (Number(typeId) === 1) return 'Cliente Final';
        if (Number(typeId) === 2) return 'Cliente Empresa';
        return `Tipo #${typeId}`;
    };

    const saveClientType = async () => {
        if (!newTypeName.value.trim()) {
            typeError.value = 'Escribe el nombre del tipo de cliente.';
            return;
        }
        savingType.value = true;
        typeError.value = '';
        try {
            if (editingTypeId.value) {
                await $api(`client-types/${editingTypeId.value}`, {
                    method: 'PUT',
                    body: { name: newTypeName.value.trim(), description: newTypeDesc.value.trim() },
                });
            } else {
                await $api('client-types', {
                    method: 'POST',
                    body: { name: newTypeName.value.trim(), description: newTypeDesc.value.trim() },
                });
            }
            newTypeName.value = '';
            newTypeDesc.value = '';
            editingTypeId.value = null;
            await loadClientTypes();
        } catch (err) {
            typeError.value = err?.data?.message || 'Error al guardar el tipo de cliente.';
        } finally {
            savingType.value = false;
        }
    };

    const editClientType = (t) => {
        editingTypeId.value = t.id;
        newTypeName.value = t.name;
        newTypeDesc.value = t.description || '';
    };

    const deleteClientType = async (t) => {
        if (!confirm(`¿Eliminar el tipo "${t.name}"?`)) return;
        try {
            await $api(`client-types/${t.id}`, { method: 'DELETE' });
            await loadClientTypes();
        } catch (err) {
            typeError.value = err?.data?.message || 'No se pudo eliminar este tipo.';
        }
    };
    
    const list_clients = ref([]);
    const currentPage = ref(1);
    const totalPage = ref(0);
    const searchQuery = ref(null);
    const client_final_selected_edit = ref(null);
    const client_company_selected_edit = ref(null);
    const client_selected_delete = ref(null);

    const list = async() => {
        try {
            const resp = await $api("clients?page="+currentPage.value+"&search="+(searchQuery.value ? searchQuery.value : ''),{
                method:'GET',
                onResponseError({response}){
                    console.log(response._data.error);
                }
            })
            console.log(resp);
            list_clients.value = resp.clients.data;
            totalPage.value = resp.total_page;
        } catch (error) {
            console.log(error);
        }
    }

    const addNewClient = (NewClient) => {
        console.log(NewClient);
        let backup = list_clients.value;
        list_clients.value = [];
        backup.unshift(NewClient);
        setTimeout(() => {
            list_clients.value = backup;
        }, 50);
    }

    const addEditClient = (editClient) => {
        console.log(editClient);
        let backup = list_clients.value;
        list_clients.value = [];
        let INDEX = backup.findIndex((client) => client.id == editClient.id);
        if(INDEX != -1){
            backup[INDEX] = editClient;
        }
        setTimeout(() => {
            list_clients.value = backup;
        }, 50);
    }

    const addDeleteClient = (Client) => {
        console.log(Client);
        let backup = list_clients.value;
        list_clients.value = [];
        let INDEX = backup.findIndex((pv) => pv.id == Client.id);
        if(INDEX != -1){
            backup.splice(INDEX,1);
        }
        setTimeout(() => {
            list_clients.value = backup;
        }, 50);
    }

    const editItem = (item) => {
        console.log(item);
        isClientEditDialogVisible.value = true;
        if(item.type_client == 1) {//CLIENTE FINAL
            client_final_selected_edit.value = item;
            client_company_selected_edit.value = null;
        }else{
            client_company_selected_edit.value = item;
            client_final_selected_edit.value = null;
        }
    }
    const deleteItem = (item) => {
        isClientDeleteDialogVisible.value = true;
        client_selected_delete.value = item;
    }

    const avatarText = value => {
        if (!value)
            return ''
        const nameArray = value.split(' ')
        
        return nameArray.map(word => word.charAt(0).toUpperCase()).join('')
    }

    onMounted(() => {
        list();
        loadClientTypes();
    })

    watch(currentPage,(page) => {
        console.log(page);
        list();
    })
    
    definePage({ meta: { permission: 'list_client', } });
</script>
<template>
    <div>
        <VCard title="💁‍♂️ Clientes">
            <VCardText>
                <VRow class="justify-space-between">
                    <VCol cols="12" sm="4">
                        <VTextField
                            placeholder="Buscar clientes"
                            density="compact"
                            class="me-3"
                            v-model="searchQuery"
                            @keyup.enter="list"
                        />
                    </VCol>
                    <VCol
                        cols="12"
                        md="auto"
                        class="d-flex justify-end align-center gap-3 flex-wrap ms-auto"
                    >
                        <VBtn
                            v-if="isPermission('register_client') || isPermission('edit_client')"
                            variant="outlined"
                            color="primary"
                            prepend-icon="ri-price-tag-3-line"
                            @click="isClientTypesDialogVisible = true"
                        >
                            Tipos de cliente
                        </VBtn>
                        <VBtn
                            v-if="isPermission('register_client')"
                            @click="isClientFinalAddDialogVisible = !isClientFinalAddDialogVisible"
                        >
                            Agregar Cliente Final
                            <VIcon
                                end
                                icon="ri-add-line"
                            />
                        </VBtn>
                        <VBtn
                            v-if="isPermission('register_client')"
                            @click="isClientCompanyAddDialogVisible = !isClientCompanyAddDialogVisible"
                        >
                            Agregar Cliente Empresa
                            <VIcon
                                end
                                icon="ri-add-line"
                            />
                        </VBtn>
                    </VCol>
                </VRow>
            </VCardText>

            <VTable>
              <thead>
                <tr>
                    <th class="text-uppercase" v-for="(header, index) in headers" :key="index">
                        {{ header.title }}
                    </th>
                </tr>
              </thead>

              <tbody>
                <tr
                    v-for="client in list_clients"
                    :key="client.id"
                >
                    <td>{{ client.id }}</td>
                    <td>{{ client.full_name }}</td>
                    <td>
                        <VChip size="small" color="primary" variant="tonal">
                            {{ getClientTypeName(client.type_client) }}
                        </VChip>
                    </td>
                    <td>
                        <span>{{ client.type_document }}</span>
                        <br>
                        <span>{{ client.n_document }}</span>
                    </td>
                    <!-- <td>
                        {{ client.sucursale.name }}
                    </td> -->
                    <td>
                        {{ client.email }}
                    </td>
                    <td>
                        {{ client.phone }}
                    </td>
                    <td>
                        {{ client.region }} / {{ client.provincia }} / {{ client.distrito }}
                    </td>
                    <td>
                        <VChip color="primary" v-if="client.state == 1">
                            Activo
                        </VChip>
                        <VChip color="error" v-if="client.state == 2">
                            Inactivo
                        </VChip>
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <IconBtn
                                size="small"
                                @click="editItem(client)"
                                 v-if="isPermission('edit_client')"
                            >
                                <VIcon icon="ri-pencil-line" />
                            </IconBtn>
                            <IconBtn
                                size="small"
                                @click="deleteItem(client)"
                                 v-if="isPermission('delete_client')"
                            >
                                <VIcon icon="ri-delete-bin-line" />
                            </IconBtn>
                        </div>
                    </td>
                </tr>
              </tbody>
            </VTable>

            <VPagination
                v-model="currentPage"
                :length="totalPage"
            />
        </VCard>
        <ClientFinalAddDialog v-model:isDialogVisible="isClientFinalAddDialogVisible" @addClient="addNewClient"></ClientFinalAddDialog>
        <ClientCompanyAddDialog v-model:isDialogVisible="isClientCompanyAddDialogVisible" @addClient="addNewClient"></ClientCompanyAddDialog>
        <ClientFinalEditDialog v-if="client_final_selected_edit && isClientEditDialogVisible" 
        v-model:isDialogVisible="isClientEditDialogVisible" 
        :clientSelected="client_final_selected_edit" 
        @editClient="addEditClient"></ClientFinalEditDialog>
        <ClientCompanyEditDialog v-if="client_company_selected_edit && isClientEditDialogVisible" 
        v-model:isDialogVisible="isClientEditDialogVisible" 
        :clientSelected="client_company_selected_edit" 
        @editClient="addEditClient"></ClientCompanyEditDialog>

        <ClientDeleteDialog v-if="client_selected_delete && isClientDeleteDialogVisible" 
        v-model:isDialogVisible="isClientDeleteDialogVisible" 
        :clientSelected="client_selected_delete" 
        @deleteClient="addDeleteClient"></ClientDeleteDialog>
        <VDialog
            v-model="isClientTypesDialogVisible"
            max-width="560"
        >
            <VCard title="Tipos de cliente">
                <VCardText>
                    <VAlert
                        v-if="typeError"
                        type="error"
                        variant="tonal"
                        density="compact"
                        class="mb-3"
                        closable
                        @click:close="typeError = ''"
                    >
                        {{ typeError }}
                    </VAlert>

                    <VRow class="mb-3">
                        <VCol cols="12" sm="5">
                            <VTextField
                                v-model="newTypeName"
                                label="Nombre"
                                placeholder="Ej: Mayorista, VIP"
                                density="compact"
                            />
                        </VCol>
                        <VCol cols="12" sm="5">
                            <VTextField
                                v-model="newTypeDesc"
                                label="Descripción (opcional)"
                                density="compact"
                            />
                        </VCol>
                        <VCol cols="12" sm="2" class="d-flex align-center">
                            <VBtn
                                block
                                color="primary"
                                :loading="savingType"
                                @click="saveClientType"
                            >
                                {{ editingTypeId ? 'OK' : '+' }}
                            </VBtn>
                        </VCol>
                    </VRow>

                    <VTable density="compact">
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Descripción</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="t in clientTypes" :key="t.id">
                                <td class="font-weight-semibold">{{ t.name }}</td>
                                <td class="text-caption text-medium-emphasis">{{ t.description || '—' }}</td>
                                <td class="text-right text-no-wrap">
                                    <IconBtn size="small" @click="editClientType(t)">
                                        <VIcon icon="ri-pencil-line" />
                                    </IconBtn>
                                    <IconBtn
                                        v-if="t.id !== 1 && t.id !== 2"
                                        size="small"
                                        color="error"
                                        @click="deleteClientType(t)"
                                    >
                                        <VIcon icon="ri-delete-bin-line" />
                                    </IconBtn>
                                </td>
                            </tr>
                        </tbody>
                    </VTable>
                </VCardText>
                <VCardActions>
                    <VSpacer />
                    <VBtn variant="text" @click="isClientTypesDialogVisible = false">
                        Cerrar
                    </VBtn>
                </VCardActions>
            </VCard>
        </VDialog>
    </div>
</template>