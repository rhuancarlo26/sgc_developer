<script setup>
import NavLink from '@/Components/NavLink.vue';
import { ref } from 'vue';
import {
  IconClipboardData, IconClipboardList, IconDatabaseEdit
} from "@tabler/icons-vue";

const props = defineProps({
  tipo: {
    type: Object,
    default: () => ({ id: 2 })  // Define um valor padrão para evitar erros
  }
})

const modalContratos = ref(null);
const exibirContratos = ref(false);

function abrirContratos() {
  modalContratos.value.showModal();
  exibirContratos.value = true;
}
</script>

<template>
  <div class="card card-body space-y-3">
    <div class="d-flex flex-column flex-md-row">
      <div class="col-12 col-md-1">
        <ul class="navbar-nav">

          <navLink route-name="sgc.gestao.dashboard.index" :param="2" title="Painel Gerencial"
          :icon="IconClipboardData" />

          <li v-if="can('sgc.gestao.listagem')" class="nav-item pastel-2">
            <button type="button" class="nav-link w-100 border-0 bg-transparent text-start"
              aria-haspopup="dialog" @click="abrirContratos">
              <IconClipboardList class="me-1" />
              <span class="nav-link-title">Contratos</span>
            </button>
          </li>

          <!-- Atualizar Base -->
          <navLink route-name="sgc.contratada.edicao"
          title="Atualizar Base" :icon="IconDatabaseEdit" />

        </ul>
      </div>
      <div class="col-12 col-md-11">
        <slot name="body" />
      </div>
    </div>
    <Teleport to="body">
      <dialog v-if="can('sgc.gestao.listagem')" ref="modalContratos"
        class="modal-contratos modal-content" aria-label="Gestão de Contratos" @close="exibirContratos = false" closedby="any" >
        <div class="modal-header">
          <h2 class="modal-title">Gestão de Contratos</h2>
          <button type="button" class="btn-close" aria-label="Fechar" autofocus @click="modalContratos.close()" />
        </div>
        <iframe v-if="exibirContratos" class="flex-grow-1 w-100 border-0"
          :src="route('sgc.gestao.listagem', 2)" title="Listagem de contratos" />
      </dialog>
    </Teleport>
  </div>
</template>

<style scoped>
.modal-contratos {
  width: min(96vw, 1400px);
  height: 90vh;
  height: 86dvh;
  margin: auto;
  padding: 0;
  overflow: hidden;
  
}

.modal-contratos:not([open]) {
  background-color: ;
  display: none;
}

.modal-contratos::backdrop {
  background: rgb(0 0 0 / 50%);
}
</style>
