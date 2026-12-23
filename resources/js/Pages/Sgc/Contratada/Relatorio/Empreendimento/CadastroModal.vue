<template>
  <div class="max-w-5xl mx-auto p-6">
    <!-- <h2 class="text-2xl font-semibold mb-4">Cadastrar Empreendimento</h2> -->

    <!-- Dados de teste: só aparece com `npm run dev` + VITE_SGC_DADOS_TESTE=true no .env -->
    <div v-if="dadosTesteAtivos" class="alert alert-warning d-flex align-items-center justify-content-between py-2 mb-3">
      <small><i class="bi bi-bug"></i> Modo de teste ativo (VITE_SGC_DADOS_TESTE)</small>
      <button type="button" class="btn btn-sm btn-warning" @click="preencherDadosTeste">
        <i class="bi bi-magic"></i> Preencher com dados de teste
      </button>
    </div>

    <!-- Abas -->
    <ul class="nav nav-tabs mb-4">
      <li
        v-for="(aba, index) in abas"
        :key="index"
        @click="abaAtiva = index"
        class="nav-item px-3 py-1"
        :class="{
          'nav-item px-3 py-1 bg-blue-600 bolder': abaAtiva === index,
          'nav-item px-3 py-1 bg-gray-100 text-gray-700': abaAtiva !== index,
        }"
      >
        <span :class="'nav-link' + (abaAtiva === index ? ' active' : '')">{{
          aba.nome
        }}</span>
      </li>
    </ul>

    <!-- Campos da aba ativa -->
    <div class="row">
      <!-- <form> -->
      <div
        v-for="campo in abas[abaAtiva].campos"
        :key="campo"
        class="col-md-5 mb-4 form-row"
      >
        <label class="block text-sm text-gray-600 mb-1 capitalize" style="text-align: end;">
          {{ campo.replaceAll("_", " ") }}
        </label>
        <select
          v-if="selects[campo]"
          v-model="form[campo]"
          class="w-full border rounded-lg px-3 py-2"
          :class="{ 'border-red-500': erros[campo] }"
        >
          <option value="">Selecione...</option>
          <option
            v-for="opcao in selects[campo]"
            :key="opcao.valor ?? opcao"
            :value="opcao.valor ?? opcao"
          >
            {{ opcao.rotulo ?? opcao }}
          </option>
        </select>
        <input
          v-else
          v-model="form[campo]"
          :type="tipoInput(campo)"
          class="w-full border rounded-lg px-3 py-2 border-bl"
          :class="{ 'border-red-500': erros[campo] }"
        />
        <p v-if="erros[campo]" class="text-sm text-red-500 mt-1">
          {{ erros[campo] }}
        </p>
      </div>
      <!-- </form> -->
    </div>

    <!-- Botões -->
     <button v-if="abaAtiva > 0" @click="abaAtiva--" class="mt-3 btn btn-info px-4 py-2 mx-2 rounded hover:bg-gray-400">
        Anterior
    </button>
    <button v-if="abaAtiva < abas.length - 1" @click="abaAtiva++" class="mt-3 btn btn-info px-4 py-2 mx-2 text-white rounded hover:bg-blue-700">
        Próximo
    </button>
    <div class="mt-6 flex gap-4" v-if="abaAtiva === abas.length - 1">
      <button @click="salvar" class="btn btn-success">Salvar</button>
      <button @click="limpar" class="btn btn-secondary mx-1">
        <i class="fas fa-eraser"></i>
        Limpar todo o formulário
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, defineEmits, defineProps } from "vue";
import { dadosTesteAtivos, gerarDadosTeste } from "@/Utils/DadosTeste.js";

const props = defineProps({
  empreendimentos: {
    type: Array,
    required: true,
  },
  // Opções de select vindas da página: { campo: ['A', 'B'] } ou { campo: [{ valor, rotulo }] }
  opcoesSelect: {
    type: Object,
    default: () => ({}),
  },
  // Tipo de cada coluna no banco: { campo: 'date' | 'float' | 'int' | 'text' ... }
  tiposColunas: {
    type: Object,
    default: () => ({}),
  },
  // Valores pré-preenchidos no formulário (ex.: contrato do filtro ativo)
  valoresIniciais: {
    type: Object,
    default: () => ({}),
  },
});

const emit = defineEmits(["salvar"]);

const todasColunas = Object.keys(props.empreendimentos[0] || {});
const camposPorAba = 10;

const camposSelect = {
  status: ['Ativo', 'Inativo', 'Em Construção'],
  // selects que vem da aba de empreendimentos
  tipo_de_intervencao: ['Implantação/Pavimentação', 'Adequação', 'Duplicação', 'OAE'],
  criticidade_incra: ['Alta', 'Normal'],
  criticidade_icmbio: ['Alta', 'Normal'],
};

const selects = computed(() => ({ ...camposSelect, ...props.opcoesSelect }));

const abas = computed(() => {
  const totalAbas = Math.ceil(todasColunas.length / camposPorAba);
  return Array.from({ length: totalAbas }, (_, i) => ({
    nome: `Campos: ${i + 1}`,
    campos: todasColunas.slice(i * camposPorAba, (i + 1) * camposPorAba),
  }));
});

const abaAtiva = ref(0);
const form = ref({});
const erros = ref({});

function aplicarValoresIniciais() {
  Object.entries(props.valoresIniciais || {}).forEach(([campo, valor]) => {
    if (campo in form.value && valor) form.value[campo] = valor;
  });
}

todasColunas.forEach((coluna) => (form.value[coluna] = ""));
aplicarValoresIniciais();
watch(() => props.valoresIniciais, (novos, antigos) => {
  // Atualiza apenas campos que o usuário ainda não alterou
  Object.entries(novos || {}).forEach(([campo, valor]) => {
    if (campo in form.value && (!form.value[campo] || form.value[campo] === antigos?.[campo])) {
      form.value[campo] = valor || "";
    }
  });
}, { deep: true });

function tipoInput(campo) {
  const tipoBanco = props.tiposColunas?.[campo];
  if (['date', 'datetime', 'timestamp'].includes(tipoBanco)) return "date";
  if (['float', 'double', 'decimal', 'int', 'bigint', 'smallint', 'tinyint', 'mediumint'].includes(tipoBanco)) return "number";
  campo = campo.toLowerCase();
  if (campo.includes("data")) return "date";
  if (
    campo.includes("preco") ||
    campo.includes("valor") ||
    campo.includes("area")
  )
    return "number";
  if (campo.includes("email")) return "email";
  return "text";
}

const camposObrigatorios = todasColunas.slice(0, 1); // ajuste conforme sua regra

function validar() {
  erros.value = {};
  camposObrigatorios.forEach((campo) => {
    if (!form.value[campo]) {
      erros.value[campo] = "Campo obrigatório";
    }
  });
  return Object.keys(erros.value).length === 0;
}

function salvar() {
  if (!validar()) return;
  emit("salvar", { ...form.value });
}

function preencherDadosTeste() {
  form.value = gerarDadosTeste(todasColunas, props.tiposColunas, selects.value, props.valoresIniciais);
  erros.value = {};
}

function limpar() {
  todasColunas.forEach((coluna) => (form.value[coluna] = ""));
  aplicarValoresIniciais();
  erros.value = {};
}
</script>
<style scoped>
li .active {
  border-bottom: 2px solid #f6f8fb !important;
}
.border-bl {
  border-color: #d1d5db !important;
}

.form-container {
  background-color: white;
  padding: 30px;
  border-radius: 12px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
  width: 100%;
  /* max-width: 900px; */
}

h2 {
  margin-bottom: 20px;
  color: #333;
  text-align: center;
}

.form-row {
  display: flex;
  flex-wrap: wrap;
  margin-bottom: 15px;
  align-items: center;
}

.form-row label {
  flex: 1 0 150px;
  margin-right: 10px;
  color: #555;
}

.form-row input,
.form-row select,
.form-row textarea {
  flex: 2 0 300px;
  padding: 8px 12px;
  border: 1px solid #ccc;
  border-radius: 8px;
  transition: border-color 0.3s;
  font-size: 1rem;
}

.form-row input:focus,
.form-row select:focus,
.form-row textarea:focus {
  border-color: #0077ff;
  outline: none;
}

.form-actions {
  text-align: center;
  margin-top: 20px;
}

.form-actions button {
  background-color: #0077ff;
  color: white;
  border: none;
  padding: 10px 20px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 1rem;
  transition: background-color 0.3s;
}

.form-actions button:hover {
  background-color: #005fcc;
}

.capitalize {
  text-transform: capitalize;
}

@media (max-width: 600px) {
  .form-row {
    flex-direction: column;
    align-items: stretch;
  }

  .form-row label {
    margin-bottom: 5px;
  }

  .form-row input,
  .form-row select,
  .form-row textarea {
    flex: 1 0 100%;
  }
}
</style>
<!--
    Campos que contém fórmulas ou cálculos não devem ser editáveis:
    Empreendimentos:
      - extensao
      - lp_avanco
      - li_avanco
-->
