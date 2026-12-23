/**
 * Formata data/hora para formato brasilieiro d/m/y ou para formato especificado no objeto options
 * @param dateTimeString String com dateTime
 * @param options Objeto com parametros de formação de acordo com Intl.DateTimeFormat
 */
const dateTimeFormat = (dateTimeString, options = {}) => {
    if (typeof dateTimeString !== 'string' || dateTimeString === '') {
        return ''; 
    }   
    return Intl.DateTimeFormat(
        'pt-br',
        {timeZone: 'UTC', ... options}
    ).format(new Date(dateTimeString))
}

const REGEX_DATA_ISO = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::\d{2}(?:\.\d+)?)?(?:Z|[+-]\d{2}:?\d{2})?)?$/;

/**
 * Exibe datas no padrão do banco (AAAA-MM-DD ou AAAA-MM-DD HH:MM:SS) como DD/MM/AAAA [HH:MM].
 * Valores que não são datas ISO são retornados sem alteração (apenas exibição, sem fuso).
 */
const formatarValorData = (valor) => {
    if (typeof valor !== 'string') return valor;
    const m = valor.trim().match(REGEX_DATA_ISO);
    if (!m) return valor;
    const [, a, mes, d, h, min] = m;
    const data = `${d}/${mes}/${a}`;
    return h && !(h === '00' && min === '00') ? `${data} ${h}:${min}` : data;
}

/**
 * Converte DD/MM/AAAA digitado pelo usuário para AAAA-MM-DD (formato do banco).
 * Outros valores são retornados sem alteração.
 */
const dataBrParaIso = (valor) => {
    if (typeof valor !== 'string') return valor;
    const m = valor.trim().match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
    return m ? `${m[3]}-${m[2]}-${m[1]}` : valor;
}

export {
    dateTimeFormat,
    formatarValorData,
    dataBrParaIso
}
