<script setup>

const props = defineProps({
  isDialogVisible: {
    type: Boolean,
    required: true,
  },
  sucursales:{
    type:Object,
    required:true,
  }, 
  roles:{
    type:Object,
    required:true,
  },
  selectedUser:{
    type: Object,
    required:true,
  }
})

const emit = defineEmits([
  'update:isDialogVisible',
  'editUser'
])
const name = ref(null);
const surname  = ref(null);
const email  = ref(null);
const phone  = ref(null);
const type_document  = ref('Cédula de identidad');
const n_document  = ref(null);
const role_id  = ref(null);
const sucursale_id  = ref(null);
const gender  = ref(null);
const password  = ref(null);
const FILE_AVATAR = ref(null);
const IMAGEN_PREVIZUALIZA = ref(null);
const state = ref(1);

const warning = ref(null);
const error_exits = ref(null);
const success = ref(null);

const isSuperAdminRole = computed(() => {
  const roleObj = Array.isArray(props.roles)
    ? props.roles.find(r => Number(r.id) === Number(role_id.value))
    : null

  return (roleObj?.name || props.selectedUser?.role?.name || '').toLowerCase() === 'super-admin'
})

const update = async() => {
  warning.value = null;
  error_exits.value = null;
  success.value = null;
  if(!name.value){
    setTimeout(() => {
      warning.value = "Se debe llenar el nombre del usuario";
    }, 50);
    return;
  }
  if(!surname.value && !isSuperAdminRole.value){
    setTimeout(() => {
      warning.value = "Se debe llenar el apellido del usuario";
    }, 50);
    return;
  }
  if(!email.value && !isSuperAdminRole.value){
    setTimeout(() => {
      warning.value = "Se debe llenar el correo del usuario";
    }, 50);
    return;
  }
  if(!role_id.value && !isSuperAdminRole.value){
    setTimeout(() => {
      warning.value = "Se debe llenar el rol del usuario";
    }, 50);
    return;
  }
  if(!sucursale_id.value && !isSuperAdminRole.value){
    setTimeout(() => {
      warning.value = "Se debe llenar la sucursal del usuario";
    }, 50);
    return;
  }
  if(!phone.value && !isSuperAdminRole.value){
    setTimeout(() => {
      warning.value = "Se debe llenar la telefono del usuario";
    }, 50);
    return;
  }
  if(!gender.value && !isSuperAdminRole.value){
    setTimeout(() => {
      warning.value = "Se debe seleccionar un genero para el usuario";
    }, 50);
    return;
  }
    //   if(!FILE_AVATAR.value){
    //     setTimeout(() => {
    //       warning.value = "Se debe seleccionar un imagen para el usuario";
    //     }, 50);
    //     return;
    //   }
    //   if(!password.value){
    //     setTimeout(() => {
    //       warning.value = "Se debe llenar una contraseña para el usuario";
    //     }, 50);
    //     return;
    //   }
  
  let formData = new FormData();
  formData.append("name", name.value);
  if (surname.value !== null && surname.value !== undefined) {
    formData.append("surname", surname.value);
  }
  if (password.value) {
    formData.append("password", password.value);
  }
  if (FILE_AVATAR.value) {
    formData.append("imagen", FILE_AVATAR.value);
  }
  if (!isSuperAdminRole.value) {
    formData.append("email", email.value);
    formData.append("role_id", role_id.value);
    if (sucursale_id.value) {
      formData.append("sucursale_id", sucursale_id.value);
    }
    formData.append("gender", gender.value);
    formData.append("phone", phone.value);
    formData.append("state", state.value);
    if (type_document.value) {
      formData.append("type_document", type_document.value);
    }
    if (n_document.value) {
      formData.append("n_document", n_document.value);
    }
  }
  try {
    const resp = await $api("users/"+props.selectedUser.id,{
      method:'POST',
      body: formData,
      onResponseError({response}){
        error_exits.value = response._data.error;
      }
    })
    console.log(resp);
    if(resp.message == 403){
      error_exits.value = resp.message_text;
    }else{
      success.value = "El usuario se ha editado correctamente";
      emit("editUser",resp.user);
      warning.value = null;
      error_exits.value = null;
    //   success.value = null;
    //   onFormReset();
    }
  } catch (error) {
    console.log(error);
  }
}

const loadFile = ($event) => {
    if($event.target.files[0].type.indexOf("image") < 0){
        error_exits.value = "SOLAMENTE PUEDEN SER ARCHIVOS DE TIPO IMAGEN";
      return;
    }
    error_exits.value = '';
    FILE_AVATAR.value = $event.target.files[0];
    let reader = new FileReader();
    reader.readAsDataURL(FILE_AVATAR.value);
    reader.onloadend = () => IMAGEN_PREVIZUALIZA.value = reader.result;
}


const onFormSubmit = () => {
  emit('update:isDialogVisible', false)
  emit('submit', userData.value)
}

const onFormReset = () => {
  emit('update:isDialogVisible', false)
}

const dialogVisibleUpdate = val => {
  emit('update:isDialogVisible', val)
}

onMounted(() => {
  name.value = props.selectedUser.name;  
  surname.value = props.selectedUser.surname;  
  email.value = props.selectedUser.email;  
  phone.value = props.selectedUser.phone;  
  role_id.value = props.selectedUser.role_id;  
  sucursale_id.value = props.selectedUser.sucursale_id;  
  gender.value = props.selectedUser.gender;  
  type_document.value = props.selectedUser.type_document;  
  n_document.value = props.selectedUser.n_document;  
  IMAGEN_PREVIZUALIZA.value = props.selectedUser.avatar;  

})
</script>

<template>
  <VDialog
    max-width="650"
    :model-value="props.isDialogVisible"
    @update:model-value="dialogVisibleUpdate"
  >
    <VCard class="pa-sm-11 pa-3">
      <!-- 👉 dialog close btn -->
      <DialogCloseBtn
        variant="text"
        size="default"
        @click="onFormReset"
      />

      <VCardText class="pt-5">
        <div class="text-center pb-6">
          <h4 class="text-h4 mb-2">
            Editar Usuario : {{ props.selectedUser.full_name }}
          </h4>
        </div>

        <!-- 👉 Form -->
        <VForm
          class="mt-4"
          @submit.prevent="update"
        >
          <VRow>
            <!-- 👉 First Name -->
            <VCol
              cols="6"
            >
              <VTextField
                v-model="name"
                label="Nombre"
                placeholder="Example: Jose"
              />
            </VCol>
            <VCol
              cols="6"
            >
              <VTextField
                v-model="surname"
                label="Apellido"
                placeholder="Example: Mendoza"
              />
            </VCol>

            <VCol
              v-if="!isSuperAdminRole"
              cols="6"
            >
              <VTextField
                v-model="email"
                label="Correo"
                placeholder="Example: laravest@gmail.com"
              />
            </VCol>

            <VCol
              v-if="!isSuperAdminRole"
              cols="6"
            >
              <VTextField
                v-model="phone"
                type="number"
                label="Telefono"
                placeholder="Example: 9999999"
              />
            </VCol>


            <VCol
              v-if="!isSuperAdminRole"
              cols="6"
            >
                <VSelect
                    :items="[
                        'Cédula de identidad',
                    ]"
                    v-model="type_document"
                    label="Tipo de documento"
                    placeholder="Seleccionar opción"
                    eager
                />
            </VCol>

            <VCol
              v-if="!isSuperAdminRole"
              cols="6"
            >
              <VTextField
                v-model="n_document"
                type="number"
                label="N° de documento"
                placeholder="Example: 9999999"
              />
            </VCol>

            <VCol
              v-if="!isSuperAdminRole"
              cols="6"
            >
                <VSelect
                    :items="props.roles"
                    item-title="name"
                    item-value="id"
                    v-model="role_id"
                    label="Rol"
                    placeholder="Seleccionar opción"
                    eager
                />
            </VCol>

            <VCol
              v-if="!isSuperAdminRole"
              cols="6"
            >
                <VSelect
                    :items="props.sucursales"
                    item-title="name"
                    item-value="id"
                    v-model="sucursale_id"
                    label="Sucursal"
                    placeholder="Seleccionar opción"
                    eager
                />
            </VCol>

            <VCol
              v-if="!isSuperAdminRole"
              cols="6"
            >
              <VRadioGroup v-model="gender">
                <VRadio
                  label="Masculino"
                  value="M"
                />
                <VRadio
                    label="Femenino"
                    value="F"
                />
              </VRadioGroup>
            </VCol>

            <VCol
              v-if="!isSuperAdminRole"
              cols="6"
            >
                <VSelect
                    :items="[
                        {
                            name: 'Activo',
                            id: 1,
                        },
                        {
                            name: 'Inactivo',
                            id: 2,
                        },
                    ]"
                    item-title="name"
                    item-value="id"
                    v-model="state"
                    label="Estado"
                    placeholder="Seleccionar opción"
                    eager
                />
            </VCol>

            <VCol
              cols="6"
            >
                <VFileInput label="Avatar" @change="loadFile($event)" />

                <VImg
                    v-if="IMAGEN_PREVIZUALIZA"
                 width="250"
                 height="176"
                 :src="IMAGEN_PREVIZUALIZA">

                </VImg>
            </VCol>

            <VCol
              cols="6"
            >
                <VTextField
                    v-model="password"
                    type="password"
                    label="Contraseña"
                    placeholder="************"
                />
            </VCol>

            <VCol
              cols="12"
              v-if="warning"
            >
              <VAlert
                closable
                close-label="Cerrar alerta"
                color="warning"
              >
              {{ warning }}
              </VAlert>
            </VCol>
            <VCol
              cols="12"
              v-if="error_exits"
            >
              <VAlert
                closable
                close-label="Cerrar alerta"
                color="error"
              >
              {{ error_exits }}
              </VAlert>
            </VCol>
            <VCol
              cols="12"
              v-if="success"
            >
              <VAlert
                closable
                close-label="Cerrar alerta"
                color="success"
              >
              {{ success }}
              </VAlert>
            </VCol>
            <VCol
              cols="12"
            >

            </VCol>
            <!-- 👉 Submit and Cancel -->
            <VCol
              cols="12"
              class="d-flex flex-wrap justify-center gap-4"
            >
              <VBtn type="submit">
                Editar
              </VBtn>

              <VBtn
                color="secondary"
                variant="outlined"
                @click="onFormReset"
              >
                Cancel
              </VBtn>
            </VCol>
          </VRow>
        </VForm>
      </VCardText>
    </VCard>
  </VDialog>
</template>
