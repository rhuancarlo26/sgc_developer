/**
 * Gerador de dados fictícios para testes de formulários (ex.: CadastroModal dos módulos de edição).
 *
 * ATIVAÇÃO: só funciona em modo dev (`npm run dev`) E com a variável abaixo no .env:
 *     VITE_SGC_DADOS_TESTE=true
 * Para desativar, remova a linha (ou use false) e reinicie o `npm run dev`.
 * Em build de produção (`npm run build`) fica sempre desativado.
 */
export const dadosTesteAtivos =
    !!import.meta.env?.DEV && String(import.meta.env?.VITE_SGC_DADOS_TESTE).toLowerCase() === 'true';

const UFS = ['SC', 'PR', 'RS', 'SP', 'MG', 'GO', 'BA', 'PE', 'MT', 'PA'];
const BRS = ['101', '116', '153', '163', '282', '364', '040', '381'];
const SIM_NAO = ['Sim', 'Não'];

const sortear = (lista) => lista[Math.floor(Math.random() * lista.length)];
const inteiro = (min, max) => Math.floor(Math.random() * (max - min + 1)) + min;
const decimal = (min, max, casas = 2) => +(Math.random() * (max - min) + min).toFixed(casas);
const pad = (n, t) => String(n).padStart(t, '0');

function dataAleatoria() {
    const inicio = new Date(2022, 0, 1).getTime();
    const fim = new Date(2026, 11, 31).getTime();
    const d = new Date(inicio + Math.random() * (fim - inicio));
    return `${d.getFullYear()}-${pad(d.getMonth() + 1, 2)}-${pad(d.getDate(), 2)}`;
}

const numeroSei = () => `50600.${pad(inteiro(1, 99999), 6)}/${inteiro(2022, 2026)}-${pad(inteiro(1, 99), 2)}`;

/** Valor fictício para campos de texto, de acordo com o nome da coluna. */
function textoPorNome(campo) {
    const c = campo.toLowerCase();
    if (c === 'cod_emp') return `TESTE-${inteiro(100, 999)}`;
    if (c === 'cod_siac') return `SIAC-${inteiro(1000, 9999)}`;
    if (c.includes('sei') || c.startsWith('processo')) return numeroSei();
    if (c.includes('data')) return dataAleatoria(); // colunas "data" gravadas como texto
    if (/^br\d*$/.test(c)) return sortear(BRS);
    if (/^uf\d*$/.test(c)) return sortear(UFS);
    if (c === 'br_uf') return `BR-${sortear(BRS)}/${sortear(UFS)}`;
    if (c.startsWith('km')) return decimal(0, 600, 1).toFixed(1);
    if (c.startsWith('subtrecho')) return `${sortear(BRS)}B${sortear(UFS)}${pad(inteiro(10, 999), 4)}`;
    if (c === 'extensao') return decimal(1, 150, 1).toFixed(1);
    if (c === 'coordenadas') return `${decimal(-30, -5, 5)}, ${decimal(-55, -35, 5)}`;
    if (c.startsWith('apto') || c.startsWith('medicao') || c.startsWith('forum')) return sortear(SIM_NAO);
    if (c.startsWith('qtd') || c.startsWith('r_')) return String(inteiro(1, 500));
    if (c === 'avanco') return `${inteiro(0, 100)}%`;
    if (c === 'und') return sortear(['un', 'km', 'mês', 'relatório']);
    if (c.includes('prazo')) return `${inteiro(30, 365)} dias`;
    if (c === 'empresa' || c.includes('contratada')) return 'Empresa Teste Ltda';
    if (c.includes('situacao')) return sortear(['Em andamento', 'Concluído', 'Em análise', 'Aguardando']);
    if (c.includes('criticidade')) return sortear(['Alta', 'Normal']);
    if (c.includes('descricao') || c === 'relatorio' || c === 'campo') return `Texto de teste para ${campo.replaceAll('_', ' ')}`;
    return `Teste ${campo.replaceAll('_', ' ')}`;
}

/**
 * Gera um valor fictício para um campo.
 * @param {string} campo     Nome da coluna
 * @param {string} tipo      Tipo da coluna no banco (date, float, int, text, varchar...)
 * @param {Array}  opcoes    Opções do select, se houver (strings ou { valor, rotulo })
 */
export function valorTeste(campo, tipo = '', opcoes = null) {
    if (Array.isArray(opcoes) && opcoes.length) {
        const opcao = sortear(opcoes);
        return opcao?.valor ?? opcao;
    }
    const t = String(tipo).toLowerCase();
    if (['date', 'datetime', 'timestamp'].includes(t)) return dataAleatoria();
    if (['float', 'double', 'decimal'].includes(t)) return decimal(1, 100000);
    if (['int', 'bigint', 'smallint', 'tinyint', 'mediumint'].includes(t)) return inteiro(1, 1000);
    const valor = textoPorNome(campo);
    return t === 'varchar' ? String(valor).slice(0, 20) : valor;
}

/**
 * Preenche um objeto de formulário com dados fictícios.
 * @param {string[]} campos
 * @param {Object}   tipos    { campo: tipo }
 * @param {Object}   selects  { campo: opcoes }
 * @param {Object}   manter   Valores que não devem ser sobrescritos (ex.: contrato do filtro)
 */
export function gerarDadosTeste(campos, tipos = {}, selects = {}, manter = {}) {
    return Object.fromEntries(
        campos.map((campo) => [campo, manter[campo] || valorTeste(campo, tipos[campo], selects[campo])])
    );
}
