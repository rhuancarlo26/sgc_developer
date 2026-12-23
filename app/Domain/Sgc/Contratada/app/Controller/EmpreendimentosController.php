<?php

namespace App\Domain\Sgc\Contratada\app\Controller;
use App\Shared\Http\Controllers\Controller;
use App\Models\SgcvwSubprodutos;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Domain\Sgc\Contratada\app\Services\RelatorioService;
use Inertia\Inertia;
use Inertia\Response;
// use App\Imports\YourImportClass;
use App\Domain\Sgc\Contratada\app\Imports\YourImportClass;
use App\Domain\Sgc\Contratada\app\Services\ContratosService;
use App\Domain\Sgc\Contratada\app\Services\EmpreendimentosService;
use App\Models\Contrato;
use App\Models\ContratoTipo;
use App\Models\DashexcelEmpreendimentos;
use App\Models\SgcvwEmpreendimentos;
use App\Models\SgcvwEstudos;
use App\Models\Sgcvwempfases;
use App\Models\SgcFaunaCampanha;
use App\Models\SgcEspeleoCampanha;
use App\Models\SgcPmqa;
use App\Models\SgcMalarigeno;
use App\Models\SgcRima;
use App\Models\ChangeLog;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

use App\Exports\EmpreendimentoExport;
// use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Pagination\LengthAwarePaginator;



class EmpreendimentosController extends Controller
{
    public function __construct(
        private readonly EmpreendimentosService $empreendimentoService,
        private readonly ContratosService $contratosService
    ) {
    }
    //
    public function import(Request $request, $empreendimento)
    {
        $file = $request->file('excel_file');
        Excel::import(new YourImportClass, $file);
        return redirect()->back()->with('success', 'Arquivo Excel importado com sucesso.');
    }
    /**
     * Empreendimentos: Sistema de Edição Interativo no Front-End --------------------------------------------------------
     */
    public function editavel(): Response
    {
        $empreendimentos = SgcvwEmpreendimentos::with(['changelogs'])->get();
        return Inertia::render('Sgc/Contratada/Relatorio/Empreendimento/Edicao', [
            'empreendimentos' => $empreendimentos,
            'colunasCadastro' => $this->colunasCadastro(SgcvwEmpreendimentos::class),
            'tiposColunas' => $this->tiposColunas(SgcvwEmpreendimentos::class),
            'opcoesContrato' => $this->opcoesContrato(),
        ]);
    }
    public function editavelestudos(Request $request): Response
    {
        $query = SgcvwEstudos::with(['changelogs.user']);
        if ($request->filled('contrato')) {
            $query->where('contrato', $request->input('contrato'));
        }
        $dadosFiltros = [
            'contratosDisponiveis' => SgcvwEstudos::query()->whereNotNull('contrato')->where('contrato', '!=', '')->distinct()->orderBy('contrato')->pluck('contrato'),
            'filtros' => $request->only(['contrato', 'ordenarPor', 'ordem']),
            'colunasCadastro' => $this->colunasCadastro(SgcvwEstudos::class),
            'tiposColunas' => $this->tiposColunas(SgcvwEstudos::class),
            'opcoesContrato' => $this->opcoesContrato(),
        ];

        if ($request->filled('ordenarPor')) {
            $coluna = $request->get('ordenarPor');
            $ordem = $request->get('ordem', 'asc');
            abort_unless(in_array($ordem, ['asc', 'desc'], true) && ($coluna === 'data_ultima_alteracao' || Schema::hasColumn('sgcvw_estudos', $coluna)), 422);

            if ($coluna === 'data_ultima_alteracao') {
                // Para campo computado, você pode usar Collection ou subquery
                $registros = $query->get()->sortByDesc(function ($item) {
                    return $item->data_ultima_alteracao;
                });

                // Paginar manualmente
                $pagina = $request->get('page', 1);
                $porPagina = 50;
                $paginado = $registros->forPage($pagina, $porPagina);

                return Inertia::render('Sgc/Contratada/Relatorio/Empreendimento/EdicaoEstudos', [
                    ...$dadosFiltros,
                    'empreendimentos' => new LengthAwarePaginator(
                        $paginado->values(),
                        $registros->count(),
                        $porPagina,
                        $pagina,
                        ['path' => $request->url(), 'query' => $request->query()]
                    ),
                ]);
            } else {
                $query->orderBy($coluna, $ordem);
            }
        }

        $empreendimentos = $query->paginate(50)->appends($request->query());

        return Inertia::render('Sgc/Contratada/Relatorio/Empreendimento/EdicaoEstudos', [
            ...$dadosFiltros,
            'empreendimentos' => $empreendimentos,
        ]);
    }
    public function editavelprodutos(Request $request): Response
    {
        $query = SgcvwSubprodutos::with(['changelogs.user']);
        if ($request->filled('contrato')) {
            $query->where('contrato', $request->input('contrato'));
        }
        $dadosFiltros = [
            'contratosDisponiveis' => SgcvwSubprodutos::query()->whereNotNull('contrato')->where('contrato', '!=', '')->distinct()->orderBy('contrato')->pluck('contrato'),
            'filtros' => $request->only(['contrato', 'ordenarPor', 'ordem']),
            'colunasCadastro' => $this->colunasCadastro(SgcvwSubprodutos::class),
            'tiposColunas' => $this->tiposColunas(SgcvwSubprodutos::class),
            'opcoesContrato' => $this->opcoesContrato(),
        ];

        if ($request->filled('ordenarPor')) {
            $coluna = $request->get('ordenarPor');
            $ordem = $request->get('ordem', 'asc');
            abort_unless(in_array($ordem, ['asc', 'desc'], true) && ($coluna === 'data_ultima_alteracao' || Schema::hasColumn('sgcvw_subprodutos', $coluna)), 422);

            if ($coluna === 'data_ultima_alteracao') {
                // Para campo computado, você pode usar Collection ou subquery
                $registros = $query->get()->sortByDesc(function ($item) {
                    return $item->data_ultima_alteracao;
                });

                // Paginar manualmente
                $pagina = $request->get('page', 1);
                $porPagina = 50;
                $paginado = $registros->forPage($pagina, $porPagina);

                return Inertia::render('Sgc/Contratada/Relatorio/Empreendimento/EdicaoProdutos', [
                    ...$dadosFiltros,
                    'empreendimentos' => new LengthAwarePaginator(
                        $paginado->values(),
                        $registros->count(),
                        $porPagina,
                        $pagina,
                        ['path' => $request->url(), 'query' => $request->query()]
                    ),
                ]);
            } else {
                $query->orderBy($coluna, $ordem);
            }
        }

        $empreendimentos = $query->paginate(50)->appends($request->query());

        return Inertia::render('Sgc/Contratada/Relatorio/Empreendimento/EdicaoProdutos', [
            ...$dadosFiltros,
            'empreendimentos' => $empreendimentos,
        ]);
    }
    public function updatecampo(Request $request, $id)
    {
        $empreendimento = SgcvwEmpreendimentos::findOrFail($id);

        // Obtém a chave e o valor da requisição
        $campo = array_keys($request->all())[0]; // Pega a chave no request
        $valor = $request->input($campo); // Pega o valor

        // Se o campo existe
        if (Schema::hasColumn('sgcvw_empreendimentos', $campo)) {
            $dadosContrato = $this->dadosContratoDoCampo($campo, $valor, $empreendimento->getOriginal($campo), 'contrato_est_ambiental');
            if ($dadosContrato === false) {
                return redirect()->back()->with('message', [
                    'type' => 'error',
                    'content' => $campo === 'contrato_id'
                        ? 'O contrato_id é calculado automaticamente a partir do campo contrato_est_ambiental.'
                        : "Contrato \"{$valor}\" não encontrado entre os contratos de Estudo Ambiental.",
                ]);
            }
            $old_value = $empreendimento->getOriginal($campo);
            $empreendimento->update([$campo => $valor] + $dadosContrato);
            // if ($oldValue != $newValue) {
            ChangeLog::create([
                'user_id' => auth()->id(),
                'table_name' => 'sgcvw_empreendimentos',
                'record_id' => $id,
                'field' => $campo,
                'old_value' => $old_value,
                'new_value' => $valor,
                'status' => 'updated',
            ]);
            // }
            // return response()->json(['success' => true, 'message' => 'Campo atualizado com sucesso!']);
            return redirect()->back()->with('success', 'Empreendimento atualizado com sucesso!');
        }

        return response()->json(['success' => false, 'message' => 'Campo inválido.'], 400);
    }
    public function updatecampoestudos(Request $request, $id)
    {
        $empreendimento = SgcvwEstudos::findOrFail($id);
        $campo = array_keys($request->all())[0]; // Pega a chave no request
        $valor = $request->input($campo); // Pega o valor
        if (Schema::hasColumn('sgcvw_estudos', $campo)) {
            $dadosContrato = $this->dadosContratoDoCampo($campo, $valor, $empreendimento->getOriginal($campo), 'contrato');
            if ($dadosContrato === false) {
                return redirect()->back()->with('message', [
                    'type' => 'error',
                    'content' => $campo === 'contrato_id'
                        ? 'O contrato_id é calculado automaticamente a partir do campo contrato.'
                        : "Contrato \"{$valor}\" não encontrado entre os contratos de Estudo Ambiental.",
                ]);
            }
            $old_value = $empreendimento->getOriginal($campo);
            $empreendimento->update([$campo => $valor] + $dadosContrato);
            ChangeLog::create([
                'user_id' => auth()->id(),
                'table_name' => 'sgcvw_estudos',
                'record_id' => $id,
                'field' => $campo,
                'old_value' => $old_value,
                'new_value' => $valor,
                'status' => 'updated',
            ]);
            return redirect()->back()->with('success', 'Estudo atualizado com sucesso!');
            // return response()->json(['success' => true, 'message' => 'Campo válido.'], 400);
        }
        return response()->json(['success' => false, 'message' => 'Campo inválido.'], 400);
    }
    public function updatecampoprodutos(Request $request, $id)
    {
        $empreendimento = SgcvwSubprodutos::findOrFail($id);
        $campo = array_keys($request->all())[0]; // Pega a chave no request
        $valor = $request->input($campo); // Pega o valor
        if (Schema::hasColumn('sgcvw_subprodutos', $campo)) {
            $dadosContrato = $this->dadosContratoDoCampo($campo, $valor, $empreendimento->getOriginal($campo), 'contrato');
            if ($dadosContrato === false) {
                return redirect()->back()->with('message', [
                    'type' => 'error',
                    'content' => $campo === 'contrato_id'
                        ? 'O contrato_id é calculado automaticamente a partir do campo contrato.'
                        : "Contrato \"{$valor}\" não encontrado entre os contratos de Estudo Ambiental.",
                ]);
            }
            $old_value = $empreendimento->getOriginal($campo);
            $empreendimento->update([$campo => $valor] + $dadosContrato);
            ChangeLog::create([
                'user_id' => auth()->id(),
                'table_name' => 'sgcvw_subprodutos',
                'record_id' => $id,
                'field' => $campo,
                'old_value' => $old_value,
                'new_value' => $valor,
                'status' => 'updated',
            ]);
            return redirect()->back()->with('success', 'Produto atualizado com sucesso!');
            // return response()->json(['success' => true, 'message' => 'Campo válido.'], 400);
        }
        return response()->json(['success' => false, 'message' => 'Campo inválido.'], 400);
    }
    public function index(ContratoTipo $tipo, Request $request, $empreendimento): Response
    {
        $posts = SgcvwEmpreendimentos::all();
        $subprodutos_por_empreendimento = SgcvwEmpreendimentos::where('id', $empreendimento)->get();
        $empreendimentos2 = SgcvwEmpreendimentos::where('id', $empreendimento)->first(); //Para a aba Dados gerais
        $estudos = SgcvwEstudos::all();
        $subprodutos = SgcvwSubprodutos::all();
        $fases = Sgcvwempfases::where('empreendimento_id', $empreendimento)->get();

        $searchParams = $request->all('columns', 'value');

        $contratos = $this->contratosService->Contratos($tipo, $searchParams);
        #############################################################################################################
        // filtros em estudos para a timeline - Família EIA
        $where_familia_eia = [
            'cod_emp' => $empreendimentos2->cod_emp,
            'familia' => 'EIA'
        ];
        #############################################################################################################
        // filtros em estudos para a timeline - Família EIA
        $fm_eia_estudos_empreendimento = SgcvwEstudos::where($where_familia_eia)->get();
        // $fm_eia_estudos_familia_status = SgcvwEstudos::where($where_familia_eia)->whereNull('familia')->doesntExist();
        // $fm_eia_estudos_familia_va_sei = SgcvwEstudos::where($where_familia_eia)->whereNull('versao_aceita_sei')->doesntExist();
        // $fm_eia_estudos_familia_rq_ext = SgcvwEstudos::where($where_familia_eia)->whereNull('req_ext_sei')->doesntExist();
        // $fm_eia_estudos_fa_aut_ext_sei = SgcvwEstudos::where($where_familia_eia)->whereNull('aut_ext_sei')->doesntExist();
        // $fm_eia_estudos_f_data_req_ext = SgcvwEstudos::where($where_familia_eia)->max('req_ext_data');
        // $fm_eia_estudos_fa_aut_ext_dta = SgcvwEstudos::where($where_familia_eia)->max('aut_ext_data');
        #############################################################################################################
        // filtros em estudos para a timeline - Família PBA
        $where_familia_pba = [
            'cod_emp' => $empreendimentos2->cod_emp,
            'familia' => 'PBA'
        ];
        // Família PBA ESTUDOS
        $fm_pba_estudos_empreendimento = SgcvwEstudos::where($where_familia_pba)->get();
        // $fm_pba_estudos_familia_status = SgcvwEstudos::where($where_familia_pba)->whereNull('familia')->doesntExist();
        // $fm_pba_estudos_familia_va_sei = SgcvwEstudos::where($where_familia_pba)->whereNull('versao_aceita_sei')->doesntExist();
        // $fm_pba_estudos_familia_rq_ext = SgcvwEstudos::where($where_familia_pba)->whereNull('req_ext_sei')->doesntExist();
        // $fm_pba_estudos_fa_aut_ext_sei = SgcvwEstudos::where($where_familia_pba)->whereNull('aut_ext_sei')->doesntExist();
        // $fm_pba_estudos_f_data_req_ext = SgcvwEstudos::where($where_familia_pba)->max('req_ext_data');
        // $fm_pba_estudos_fa_aut_ext_dta = SgcvwEstudos::where($where_familia_pba)->max('aut_ext_data');
        #############################################################################################################
        // filtros em estudos para a timeline - Item Edital 3.1.1
        $where_itemedital_311 = [
            'cod_emp' => $empreendimentos2->cod_emp,
            'item_edital' => '3.1.1'
        ];
        $abio_emp_estudos_311 = SgcvwEstudos::where($where_itemedital_311)->get();
        #############################################################################################################
        // filtros em estudos para a timeline - Familia ASV
        $where_familia_asv = [
            'cod_emp' => $empreendimentos2->cod_emp,
            'familia' => 'ASV'
        ];
        $asv_emp_estudos = SgcvwEstudos::where($where_familia_asv)->get();
        #############################################################################################################
        // filtros em estudos para a timeline - Item Edital 5.3.1
        $iphan_emp_estudos_521 = SgcvwEstudos::where(['cod_emp' => $empreendimentos2->cod_emp])->where('item_edital', 'like', '%5.2.1%')->get();
        $iphan_emp_estudos_531 = SgcvwEstudos::where(['cod_emp' => $empreendimentos2->cod_emp])->where('item_edital', 'like', '%5.3.1%')->get();
        
            $campanhasDetalhadas = collect();

            $campanhasFauna = SgcFaunaCampanha::where('cod_emp', $empreendimentos2->cod_emp)
                ->where('id_contrato', $empreendimentos2->contrato_id)
                ->where('status', 'Aprovada')
                ->get(['id', 'id_contrato', 'id_campanha', 'subproduto', 'status', 'data_ini', 'data_fim', 'sei_dnit', 'modo_preenchimento'])
                ->map(fn ($campanha) => [
                    'produto' => 'Fauna',
                    'modo_preenchimento' => $campanha->modo_preenchimento,
                    'contrato_id' => $campanha->id_contrato,
                    'campanha_id' => $campanha->id,
                    'identificador' => $campanha->id_campanha ?? $campanha->id,
                    'subproduto' => $campanha->subproduto,
                    'status' => $campanha->status,
                    'data_inicial' => $campanha->data_ini,
                    'data_final' => $campanha->data_fim,
                    'sei_dnit' => $campanha->sei_dnit,
                ]);

            $campanhasEspeleologia = SgcEspeleoCampanha::where('cod_emp', $empreendimentos2->cod_emp)
                ->where('id_contrato', $empreendimentos2->contrato_id)
                ->where('status', 'Aprovada')
                ->get(['id', 'id_contrato', 'id_campanha', 'subproduto', 'status', 'created_at'])
                ->map(fn ($campanha) => [
                    'produto' => 'Espeleologia',
                    'contrato_id' => $campanha->id_contrato,
                    'campanha_id' => $campanha->id,
                    'identificador' => $campanha->id_campanha ?? $campanha->id,
                    'subproduto' => $campanha->subproduto,
                    'status' => $campanha->status,
                    'data_inicial' => $campanha->created_at,
                    'data_final' => null,
                    'sei_dnit' => null,
                ]);

            $campanhasPmqa = SgcPmqa::where('cod_emp', $empreendimentos2->cod_emp)
                ->where('id_contrato', $empreendimentos2->contrato_id)
                ->where('status_aprovacao', 'Aprovada')
                ->get(['id', 'id_contrato', 'subproduto', 'status_aprovacao', 'created_at'])
                ->map(fn ($campanha) => [
                    'produto' => 'PMQA',
                    'contrato_id' => $campanha->id_contrato,
                    'campanha_id' => $campanha->id,
                    'identificador' => $campanha->id,
                    'subproduto' => $campanha->subproduto,
                    'status' => $campanha->status_aprovacao,
                    'data_inicial' => $campanha->created_at,
                    'data_final' => null,
                    'sei_dnit' => null,
                ]);

            $campanhasMalarigeno = SgcMalarigeno::where('cod_emp', $empreendimentos2->cod_emp)
                ->where('id_contrato', $empreendimentos2->contrato_id)
                ->where('status', 'Aprovada')
                ->get(['id', 'id_contrato', 'id_campanha', 'subproduto', 'status', 'created_at', 'sei_dnit'])
                ->map(fn ($campanha) => [
                    'produto' => 'Malarígeno',
                    'contrato_id' => $campanha->id_contrato,
                    'campanha_id' => $campanha->id,
                    'identificador' => $campanha->id_campanha ?? $campanha->id,
                    'subproduto' => $campanha->subproduto,
                    'status' => $campanha->status,
                    'data_inicial' => $campanha->created_at,
                    'data_final' => null,
                    'sei_dnit' => $campanha->sei_dnit,
                ]);

            $campanhasRima = SgcRima::where('cod_emp', $empreendimentos2->cod_emp)
                ->where('id_contrato', $empreendimentos2->contrato_id)
                ->where('status', 'Aprovada')
                ->get(['id', 'id_contrato', 'id_campanha', 'subproduto', 'status', 'created_at', 'sei_dnit'])
                ->map(fn ($campanha) => [
                    'produto' => 'Rima',
                    'contrato_id' => $campanha->id_contrato,
                    'campanha_id' => $campanha->id,
                    'identificador' => $campanha->id_campanha ?? $campanha->id,
                    'subproduto' => $campanha->subproduto,
                    'status' => $campanha->status,
                    'data_inicial' => $campanha->created_at,
                    'data_final' => null,
                    'sei_dnit' => $campanha->sei_dnit,
                ]);

            $campanhasDetalhadas = $campanhasDetalhadas
                ->merge($campanhasFauna)
                ->merge($campanhasEspeleologia)
                ->merge($campanhasPmqa)
                ->merge($campanhasMalarigeno)
                ->merge($campanhasRima)
                ->sortBy([
                    ['produto', 'asc'],
                    ['identificador', 'desc'],
                ])
                ->values();

            $campanhasPorProduto = $campanhasDetalhadas
                ->groupBy('produto')
                ->map(fn ($itens, $produto) => [
                    'produto' => $produto,
                    'quantidade' => $itens->count(),
                ])
                ->values();

        return Inertia::render('Sgc/Contratada/Relatorio/Empreendimento/Index', [
            ...$contratos,
            'tipo' => $tipo,
            'posts' => $posts,
            'empreendimentos' => $subprodutos_por_empreendimento,
            'estudos' => $estudos,
            'subprodutos' => $subprodutos,
            'empreendimentos2' => $empreendimentos2,
            'fases' => $fases,
            // EIA
            'fm_eia_estudos_empreendimento' => $fm_eia_estudos_empreendimento,
            // PBA
            'fm_pba_estudos_empreendimento' => $fm_pba_estudos_empreendimento,
            // 3.1.1
            'abio_emp_estudos_311' => $abio_emp_estudos_311,
            // ASV
            'asv_emp_estudos' => $asv_emp_estudos,
            // IPHAN
            'iphan_emp_estudos_521' => $iphan_emp_estudos_521,
            'iphan_emp_estudos_531' => $iphan_emp_estudos_531,
            'campanhas_por_produto' => $campanhasPorProduto,
            'campanhas_detalhadas' => $campanhasDetalhadas,
        ]);
    }
    public function search(Request $request)
    {
        $query = DashexcelEmpreendimentos::query();

        if ($request->has('empreendimento')) {
            $query->where('empreendimento', 'like', '%' . $request->input('empreendimento') . '%');
        }

        if ($request->has('produto')) {
            $query->where('produto', 'like', '%' . $request->input('produto') . '%');
        }

        if ($request->has('subproduto')) {
            $query->where('subproduto', 'like', '%' . $request->input('subproduto') . '%');
        }

        if ($request->has('data')) {
            $query->whereDate('data', $request->input('data'));
        }

        $posts = $query->get();

        return response()->json($posts);
    }
    // searchempreendimentos
    public function searchempreendimentos(Request $request)
    {
        $query = SgcvwEmpreendimentos::query();

        if ($request->has('cod_emp')) {
            $query->where('cod_empd', 'like', '%' . $request->input('cod_emp') . '%');
        }
        // echo '<pre>';
        // print_r($request);
        // echo '</qpre>';
        if ($request->has('criticidade') and $request->input('criticidade') !== "") {
            if ($request->input('criticidade') == "criticidade_ibama_oema") {
                $query->where('criticidade_ibama_oema', 'like', '%' . $request->input('prioridade') . '%');
            }
        }
        // $query->where('criticidade_ibama_oema', 'like', '%lt%');

        $posts = $query->get();

        return response()->json($posts);
    }

    public function deleteEmpreendimento($id)
    {
        // Valida se o ID do empreendimento foi enviado

        try {
            // Encontra o empreendimento pelo ID e deleta
            $empreendimento = SgcvwEmpreendimentos::findOrFail($id);
            $empreendimento->delete();

            // Retorna uma resposta de sucesso
            return redirect()->back()->with('success', 'Empreendimento deletado com sucesso.');
        } catch (\Exception $e) {
            // Caso ocorra um erro, retorna uma mensagem de erro
            return redirect()->back()->with('error', 'Erro ao deletar empreendimento: ' . $e->getMessage());
        }
    }

    public function cadastrarempreendimento(Request $request)
    {
        return $this->cadastrarRegistro($request, SgcvwEmpreendimentos::class, 'contrato_est_ambiental', 'Empreendimento cadastrado com sucesso!', 'Erro ao cadastrar Empreendimento');
    }
    public function cadastrarestudo(Request $request)
    {
        return $this->cadastrarRegistro($request, SgcvwEstudos::class, 'contrato', 'Estudo cadastrado com sucesso!', 'Erro ao cadastrar Estudo');
    }
    public function cadastrarsubproduto(Request $request)
    {
        return $this->cadastrarRegistro($request, SgcvwSubprodutos::class, 'contrato', 'Subproduto cadastrado com sucesso!', 'Erro ao cadastrar Subproduto');
    }

    /**
     * Cadastro genérico dos módulos de edição (empreendimentos, estudos e subprodutos).
     * Preenche contrato_id a partir do número do contrato informado (ex.: "94/2022")
     * e registra o erro real no log em caso de falha.
     */
    private function cadastrarRegistro(Request $request, string $modelClass, string $campoContrato, string $msgSucesso, string $msgErro)
    {
        $data = $request->except('contrato_id');
        $data['contrato_id'] = $this->resolverContratoId($data[$campoContrato] ?? null);
        if (!empty($data[$campoContrato]) && !$data['contrato_id']) {
            return redirect()->back()->with('message', [
                'type' => 'error',
                'content' => "{$msgErro}: contrato \"{$data[$campoContrato]}\" não encontrado entre os contratos de Estudo Ambiental.",
            ]);
        }

        try {
            $modelClass::create($data);
            return redirect()->back()->with('message', [
                'type' => 'success',
                'content' => $msgSucesso,
            ]);
        } catch (\Throwable $e) {
            Log::error($msgErro, [
                'model' => $modelClass,
                'user_id' => auth()->id(),
                'erro' => $e->getMessage(),
            ]);
            return redirect()->back()->with('message', [
                'type' => 'error',
                'content' => $msgErro . ': ' . $this->mensagemErroCadastro($e),
            ]);
        }
    }

    /**
     * Campos do formulário de cadastro quando não há registros para servir de modelo.
     */
    private function colunasCadastro(string $modelClass): array
    {
        $tabela = (new $modelClass)->getTable();
        return array_values(array_diff(Schema::getColumnListing($tabela), ['id', 'contrato_id', 'created_at', 'updated_at']));
    }

    /**
     * Tipo de cada coluna no banco ({ coluna: date|float|int|text|varchar... }).
     * Usado no formulário de cadastro (tipo do input) e no gerador de dados de teste.
     */
    private function tiposColunas(string $modelClass): array
    {
        $tabela = (new $modelClass)->getTable();
        return collect(DB::select(
            'select column_name as coluna, data_type as tipo from information_schema.columns where table_schema = database() and table_name = ?',
            [$tabela]
        ))->mapWithKeys(fn ($c) => [$c->coluna => strtolower($c->tipo)])->all();
    }

    /** Tipo de contrato "Estudo Ambiental" (contrato_tipos.id), usado nos módulos de edição. */
    private const CONTRATO_TIPO_ESTUDO_AMBIENTAL = 2;

    /**
     * Opções do select de contrato: número curto ("94/2022") com a contratada no rótulo.
     */
    private function opcoesContrato(): array
    {
        return Contrato::query()
            ->where('tipo_contrato', self::CONTRATO_TIPO_ESTUDO_AMBIENTAL)
            ->orderBy('numero_contrato')
            ->get(['id', 'numero_contrato', 'contratada'])
            ->map(function ($c) {
                $valor = preg_match('/(\d+)\s*\/\s*(\d{4})\s*$/', $c->numero_contrato, $m)
                    ? (ltrim($m[1], '0') ?: '0') . '/' . $m[2]
                    : $c->numero_contrato;
                return ['valor' => $valor, 'rotulo' => trim($valor . ' - ' . $c->contratada, ' -')];
            })
            ->values()
            ->all();
    }

    /**
     * Na edição inline: quando o campo alterado é o de contrato, devolve o contrato_id correspondente.
     * Retorna [] se o campo não é de contrato (ou não mudou), ou false se o valor não corresponde a nenhum contrato
     * (ou se tentaram editar o contrato_id diretamente).
     */
    private function dadosContratoDoCampo(string $campo, $valor, $valorAtual, string $campoContrato): array|false
    {
        if ($campo === 'contrato_id') {
            return false;
        }
        if ($campo !== $campoContrato || (string) $valor === (string) $valorAtual) {
            // Não é o campo de contrato, ou o valor não mudou (preserva contratos legados não cadastrados)
            return [];
        }
        if ($valor === null || trim((string) $valor) === '') {
            return ['contrato_id' => null];
        }
        $id = $this->resolverContratoId((string) $valor);
        return $id ? ['contrato_id' => $id] : false;
    }

    /**
     * Converte o número curto do contrato ("94/2022") no id da tabela contratos
     * (numero_contrato no formato "00 00094/2022").
     */
    private function resolverContratoId(?string $numero): ?int
    {
        if (!$numero || !preg_match('/(\d+)\s*\/\s*(\d{4})/', $numero, $m)) {
            return null;
        }
        $sufixo = str_pad(ltrim($m[1], '0') ?: '0', 5, '0', STR_PAD_LEFT) . '/' . $m[2];
        return Contrato::query()
            ->where('tipo_contrato', self::CONTRATO_TIPO_ESTUDO_AMBIENTAL)
            ->where('numero_contrato', 'like', '%' . $sufixo)
            ->value('id');
    }

    /**
     * Mensagem de erro legível para o usuário (detalhe técnico completo só com APP_DEBUG).
     */
    private function mensagemErroCadastro(\Throwable $e): string
    {
        if (config('app.debug')) {
            return $e->getMessage();
        }
        if ($e instanceof \Illuminate\Database\QueryException) {
            $info = $e->errorInfo[2] ?? '';
            return match (true) {
                str_contains($info, 'Data too long') => 'um dos campos excede o tamanho permitido.',
                str_contains($info, 'Incorrect date'), str_contains($info, 'Incorrect datetime') => 'há uma data em formato inválido.',
                str_contains($info, 'Incorrect integer'), str_contains($info, 'Incorrect decimal') => 'há um campo numérico com valor inválido.',
                str_contains($info, 'cannot be null') => 'um campo obrigatório não foi preenchido.',
                str_contains($info, 'Duplicate entry') => 'já existe um registro com esses dados.',
                default => 'falha ao gravar no banco de dados.',
            };
        }
        return 'erro inesperado. Verifique o log do sistema.';
    }

    public function export(Request $request){
        $campos = explode(',', $request->input('campos', 'id,cod_emp'));
        $ordenarpor = $request->input('ordenarpor', 'id');
        $ordem = $request->input('ordem', 'desc');
        return Excel::download(new EmpreendimentoExport($campos, 'sgcvw_empreendimentos', $ordenarpor, $ordem), 'empreendimentos.xlsx');
    }
    public function estudosexport(Request $request){
        $campos = explode(',', $request->input('campos', 'id,cod_emp'));
        $ordenarpor = $request->input('ordenarpor', 'id');
        $ordem = $request->input('ordem', 'desc');
        return Excel::download(new EmpreendimentoExport($campos, 'sgcvw_estudos', $ordenarpor, $ordem, $request->input('contrato')), 'empreendimentos_estudos.xlsx');
    }
    public function subprodutosexport(Request $request){
        $campos = explode(',', $request->input('campos', 'id'));
        $ordenarpor = $request->input('ordenarpor', 'id');
        $ordem = $request->input('ordem', 'desc');
        return Excel::download(new EmpreendimentoExport($campos, 'sgcvw_subprodutos', $ordenarpor, $ordem, $request->input('contrato')), 'empreendimentos_subprodutos.xlsx');
    }

}
