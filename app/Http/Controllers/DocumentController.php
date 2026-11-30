<?php

namespace App\Http\Controllers;

use App\Imports\DocumentsImport;
use App\Models\Annexure;
use App\Models\Department;
use App\Models\Division;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\DocumentContent;

use App\Models\DocumentGrid;
use App\Models\DocumentGridData;
use App\Models\specifications;

//use App\Models\ContentsDocument;
use App\Models\DocumentHistory;
//use App\Models\ContentsDocument;
use App\Models\DocumentLanguage;
use App\Models\DocumentSubtype;
use App\Models\DocumentTraining;
use App\Models\DocumentType;
//use App\Models\DocumentTraningInformation;
use App\Models\DownloadControl;
use App\Models\DownloadHistory;
use App\Models\Grouppermission;
use App\Models\Keyword;
use App\Models\OpenStage;
use App\Models\TDSDocumentGrid;
use App\Models\PrintControl;
use App\Models\PrintHistory;
use App\Models\Process;
use App\Models\QMSDivision;
use App\Models\QMSProcess;
use App\Models\RoleGroup;
use App\Models\SetDivision;
use App\Models\Stage;
use App\Models\StageManage;
use App\Models\User;
use App\Services\DocumentService;
use Carbon\Carbon;
use Clegginabox\PDFMerger\PDFMerger;
use Dompdf\Dompdf;
use Dompdf\Options;
use Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\DocumentRequestAuditTrial;
use Mpdf\Mpdf;
use PDF;
use setasign\Fpdi\Fpdi;
use Illuminate\Support\Facades\Cache;


    // FPDI with Watermark Support (Rotation & Transparency)
    if (!class_exists('WatermarkFpdi')) {
        class WatermarkFpdi extends Fpdi
        {
            protected $angle = 0;
            protected $extgstates = [];

            public function Rotate($angle, $x = -1, $y = -1)
            {
                if ($x == -1) $x = $this->x;
                if ($y == -1) $y = $this->y;
                if ($this->angle != 0) $this->_out('Q');
                $this->angle = $angle;
                if ($angle != 0) {
                    $angle *= M_PI / 180;
                    $c = cos($angle);
                    $s = sin($angle);
                    $cx = $x * $this->k;
                    $cy = ($this->h - $y) * $this->k;
                    $this->_out(sprintf('q %.5F %.5F %.5F %.5F %.2F %.2F cm 1 0 0 1 %.2F %.2F cm', $c, $s, -$s, $c, $cx, $cy, -$cx, -$cy));
                }
            }

            public function _endpage()
            {
                if ($this->angle != 0) {
                    $this->angle = 0;
                    $this->_out('Q');
                }
                parent::_endpage();
            }

            public function SetAlpha($alpha, $bm = 'Normal')
            {
                $gs = $this->AddExtGState([
                    'ca' => $alpha,
                    'CA' => $alpha,
                    'BM' => '/' . $bm
                ]);
                $this->SetExtGState($gs);
            }

            public function AddExtGState($parms)
            {
                $n = count($this->extgstates) + 1;
                $this->extgstates[$n]['parms'] = $parms;
                return $n;
            }

            public function SetExtGState($gs)
            {
                $this->_out(sprintf('/GS%d gs', $gs));
            }

            public function _enddoc()
            {
                if (!empty($this->extgstates) && $this->PDFVersion < '1.4') {
                    $this->PDFVersion = '1.4';
                }
                parent::_enddoc();
            }

            public function _putextgstates()
            {
                for ($i = 1; $i <= count($this->extgstates); $i++) {
                    $this->_newobj();
                    $this->extgstates[$i]['n'] = $this->n;
                    $this->_put('<</Type /ExtGState');
                    $parms = $this->extgstates[$i]['parms'];
                    $this->_put(sprintf('/ca %.3F', $parms['ca']));
                    $this->_put(sprintf('/CA %.3F', $parms['CA']));
                    $this->_put(sprintf('/BM %s', $parms['BM']));
                    $this->_put('>>');
                    $this->_put('endobj');
                }
            }

            public function _putresourcedict()
            {
                parent::_putresourcedict();
                if (!empty($this->extgstates)) {
                    $this->_put('/ExtGState <<');
                    foreach ($this->extgstates as $k => $extgstate) {
                        $this->_put('/GS' . $k . ' ' . $extgstate['n'] . ' 0 R');
                    }
                    $this->_put('>>');
                }
            }

            public function _putresources()
            {
                $this->_putextgstates();
                parent::_putresources();
            }
        }
    }

class DocumentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function division(Request $request)
    {


        $new = new SetDivision;
        $new->division_id = $request->division_id;

        $new->process_id = $request->process_id;
        $new->user_id = Auth::user()->id;
        $new->save();
        //return redirect()->route('documents.create');
        $id = $request->process_id;
        return redirect()->route('documents.create', compact('id'));
    }

    public function division_old(Request $request)
    {
        $new = new Document;
        $new->originator_id = $request->originator_id;
        $new->division_id = $request->division_id;

        $new->process_id = $request->process_id;
        $new->record = $request->record;
        $new->revised = $request->revised;
        $new->revised_doc = $request->revised_doc;
        $new->document_name = $request->document_name;
        $new->short_description = $request->short_description;
        $new->due_dateDoc = $request->due_dateDoc;
        $new->sop_type = $request->sop_type;
        $new->sop_type_short = $request->sop_type_short;
        $new->description = $request->description;
        $new->notify_to = json_encode($request->notify_to);
        $new->reference_record = $request->reference_record;
        $new->department_id = $request->department_id;
        $new->document_type_id = $request->document_type_id;
        $new->document_subtype_id = $request->document_subtype_id;
        $new->document_language_id = $request->document_language_id;
        $new->keywords = $request->keywords;
        $new->effective_date = $request->effective_date;
        $new->next_review_date = $request->next_review_date;
        $new->review_period = $request->review_period;
        $new->attach_draft_doocument = $request->attach_draft_doocument;
        $new->attach_effective_docuement = $request->attach_effective_docuement;
        $new->reviewers = $request->reviewers;
        $new->approvers = $request->approvers;
        $new->reviewers_group = $request->reviewers_group;
        $new->approver_group = $request->approver_group;
        $new->revision_summary = $request->revision_summary;
        $new->revision_type = $request->revision_type;
        $new->major = $request->major;
        $new->minor = $request->minor;
        $new->stage = $request->stage;
        $new->status = $request->status;
        $new->document = $request->document;
        $new->revision = $request->revision;
        $new->revision_policy = $request->revision_policy;
        $new->training_required = $request->training_required;
        $new->trainer = $request->trainer;
        $new->comments = $request->comments;

        $new->user_id = Auth::user()->id;
        $new->save();

        return redirect()->route('documents.create');
    }

    public function dcrDivision()
    {
        return redirect()->route('change-control.create');
    }


    public function index(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | Main documents query
        |--------------------------------------------------------------------------
        */

        $query = Document::withoutTrashed()
            ->join(
                'users',
                'documents.originator_id',
                '=',
                'users.id'
            )
            ->join(
                'divisions',
                'documents.division_id',
                '=',
                'divisions.id'
            )
            ->select(
                'documents.*',
                'users.name as originator_name',
                'divisions.name as division_name'
            );

        /*
        |--------------------------------------------------------------------------
        | Apply filters only when actual value is present
        |--------------------------------------------------------------------------
        */

        if ($request->filled('status')) {
            $query->where(
                'documents.status',
                $request->status
            );
        }

        if ($request->filled('document_type_id')) {
            $query->where(
                'documents.document_type_id',
                $request->document_type_id
            );
        }

        if ($request->filled('division_id')) {
            $query->where(
                'documents.division_id',
                $request->division_id
            );
        }

        if ($request->filled('originator_id')) {
            $query->where(
                'documents.originator_id',
                $request->originator_id
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Total count
        |--------------------------------------------------------------------------
        | Clone use karenge, original query ko modify nahi karenge.
        |--------------------------------------------------------------------------
        */

        $count = (clone $query)->count();

        /*
        |--------------------------------------------------------------------------
        | Paginated documents
        |--------------------------------------------------------------------------
        */

        $documents = $query
            ->orderByDesc('documents.id')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Filter dropdown data
        |--------------------------------------------------------------------------
        */

        $divisions = QMSDivision::where('status', 1)
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        /*
        * Sirf wahi document types lao jo documents table me available hain.
        */
        $documentTypeIds = Document::withoutTrashed()
            ->whereNotNull('document_type_id')
            ->distinct()
            ->pluck('document_type_id')
            ->toArray();

        $documentTypes = DocumentType::whereIn(
            'id',
            $documentTypeIds
        )
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        /*
        * Status dropdown ke liye unique statuses.
        */
        $documentStatus = Document::withoutTrashed()
            ->whereNotNull('status')
            ->select('status')
            ->distinct()
            ->orderBy('status')
            ->get();

        /*
        * Originator dropdown.
        */
        $originatorIds = Document::withoutTrashed()
            ->whereNotNull('originator_id')
            ->distinct()
            ->pluck('originator_id')
            ->toArray();

        $originator = User::whereIn('id', $originatorIds)
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return view(
            'frontend.documents.index',
            compact(
                'documents',
                'count',
                'divisions',
                'originator',
                'documentTypes',
                'documentStatus',
            )
        );
    }

    public function filterRecord(Request $request)
    {
        $res = [];

        /*
        |--------------------------------------------------------------------------
        | DOCUMENT FILTER QUERY
        |--------------------------------------------------------------------------
        */

        $query = Document::query();


        // Status Filter
        if ($request->filled('status')) {

            $query->where(
                'status',
                $request->status
            );

        }


        // Document Type Filter
        if ($request->filled('document_type_id')) {

            $query->where(
                'document_type_id',
                $request->document_type_id
            );

        }


        // Division Filter
        if ($request->filled('division_id')) {

            $query->where(
                'division_id',
                $request->division_id
            );

        }


        // Originator Filter
        if ($request->filled('originator_id')) {

            $query->where(
                'originator_id',
                $request->originator_id
            );

        }


        /*
        |--------------------------------------------------------------------------
        | IMPORTANT
        | Execute Document Query
        |--------------------------------------------------------------------------
        */

        $documents = $query
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'document_page')
            ->withQueryString();


        /*
        |--------------------------------------------------------------------------
        | DOCUMENT REQUESTS
        | This is NOT filtered by above filters
        |--------------------------------------------------------------------------
        */

        $requestDocuments = DocumentRequest::orderByDesc('id')
            ->paginate(10, ['*'], 'request_page')
            ->withQueryString();


        foreach ($requestDocuments as $requestDocument) {

            $requestDocument->document_number = Document::where(
                'id',
                $requestDocument->document_id
            )->value('document_number');


            $requestDocument->request_by_name = User::where(
                'id',
                $requestDocument->request_by
            )->value('name');


            $requestDocument->request_to_name = User::where(
                'id',
                $requestDocument->request_to
            )->value('name');

        }


        /*
        |--------------------------------------------------------------------------
        | RENDER DOCUMENT TABLE
        |--------------------------------------------------------------------------
        */

        $html = view(
            'frontend.documents.comps.record_table',
            compact(
                'documents',
                'requestDocuments'
            )
        )->render();


        $res['html'] = $html;

        return response()->json($res);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function reviseCreate()
    {
        //
        $division = SetDivision::where('user_id', Auth::id())->latest()->first();
        if (!empty($division)) {
            $division->dname = Division::where('id', $division->division_id)->value('name');
            $division->pname = Process::where('id', $division->process_id)->value('process_name');
            $process = QMSProcess::where([
                'process_name' => 'New Document',
                'division_id' => $division->division_id
            ])->first();
        }
        $users = User::all();
        if (!empty($users)) {
            foreach ($users as $data) {
                $data->role = RoleGroup::where('id', $data->role)->value('name');
            }
        }
        $document = Document::all();
        if (!empty($document)) {
            foreach ($document as $temp) {
                if (!empty($temp)) {
                    $temp->division = Division::where('id', $temp->division_id)->value('name');
                    $temp->typecode = DocumentType::where('id', $temp->document_type_id)->value('typecode');
                    $temp->year = Carbon::parse($temp->created_at)->format('Y');
                }
            }
        }
        // $departments = Department::all();
        $departments = Helper::getDepartments($departmentId);

        $documentTypes = DocumentType::all();
        $documentsubTypes = DocumentSubtype::all();
        $documentLanguages = DocumentLanguage::all();
        //$reviewer = User::get();
        $reviewer = DB::table('user_roles')
            ->join('users', 'user_roles.user_id', '=', 'users.id')
            ->select('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the select statement
            ->where('user_roles.q_m_s_processes_id', $process->id)
            ->where('user_roles.q_m_s_roles_id', 2)
            ->groupBy('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the group by clause
            ->get();
        $trainer = User::get();


        // $approvers = DB::table('user_roles')
        // ->join('users', 'user_roles.user_id', '=', 'users.id')
        // ->where('user_roles.q_m_s_processes_id', $process->id)
        // ->where('q_m_s_roles_id', 1)
        // ->get();;

        $approvers = DB::table('user_roles')
            ->join('users', 'user_roles.user_id', '=', 'users.id')
            ->select('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the select statement
            ->where('user_roles.q_m_s_processes_id', $process->id)
            ->where('user_roles.q_m_s_roles_id', 1)
            ->groupBy('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the group by clause
            ->get();

        $hods = DB::table('user_roles')
            ->join('users', 'user_roles.user_id', '=', 'users.id')
            ->select('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the select statement
            ->where('user_roles.q_m_s_processes_id', $process->id)
            ->where('user_roles.q_m_s_roles_id', 4)
            ->groupBy('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the group by clause
            ->get();



        $reviewergroup = Grouppermission::where('role_id', 2)->get();
        $approversgroup = Grouppermission::where('role_id', 1)->get();
        // Retrieve the current counter value
        $counter = DB::table('record_numbers')->value('counter');

        // Generate the record number with leading zeros
        $recordNumber = str_pad($counter + 1, 5, '0', STR_PAD_LEFT);

        $user = User::all();

        return view('frontend.documents.create', compact(
            'departments',
            'documentTypes',
            'documentLanguages',
            'user',
            'reviewer',
            'approvers',
            'hods',
            'reviewergroup',
            'approversgroup',
            'trainer',
            'document',
            'users',
            'recordNumber',
            'division',
            'documentsubTypes'
        ));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {

        $division = SetDivision::where('user_id', Auth::id())->latest()->first();

        if (!empty($division)) {
            $division->dname = Division::where('id', $division->division_id)->value('name');
            $division->pname = Process::where('id', $division->process_id)->value('process_name');
            $process = QMSProcess::where([
                'process_name' => 'New Document',
                'division_id' => $division->division_id
            ])->first();
        } else {
            return "Division not found";
        }


        $users = User::all();
        if (!empty($users)) {
            foreach ($users as $data) {
                $data->role = RoleGroup::where('id', $data->role)->value('name');
            }
        }
        $document = Document::all();
        if (!empty($document)) {
            foreach ($document as $temp) {
                if (!empty($temp)) {
                    $temp->division = Division::where('id', $temp->division_id)->value('name');
                    $temp->typecode = DocumentType::where('id', $temp->document_type_id)->value('typecode');
                    $temp->year = Carbon::parse($temp->created_at)->format('Y');
                }
            }
        }

        $departments = Department::all();
        $documentTypes = DocumentType::all();
        $documentsubTypes = DocumentSubtype::all();
        $documentLanguages = DocumentLanguage::all();


        //$reviewer = User::get();
        $reviewer = DB::table('user_roles')
            ->join('users', 'user_roles.user_id', '=', 'users.id')
            ->select('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the select statement
            ->where('user_roles.q_m_s_processes_id', $process->id)
            ->where('user_roles.q_m_s_roles_id', 2)
            ->groupBy('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the group by clause
            ->get();


        //sdd($temp->division_id);
        $approvers = DB::table('user_roles')
            ->join('users', 'user_roles.user_id', '=', 'users.id')
            ->select('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the select statement
            ->where('user_roles.q_m_s_processes_id', $process->id)
            ->where('user_roles.q_m_s_roles_id', 1)
            ->groupBy('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the group by clause
            ->get();

        $hods = DB::table('user_roles')
            ->join('users', 'user_roles.user_id', '=', 'users.id')
            ->select('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the select statement
            ->where('user_roles.q_m_s_processes_id', $process->id)
            ->where('user_roles.q_m_s_roles_id', 4)
            ->groupBy('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the group by clause
            ->get();


        $trainer = User::get();

        $reviewergroup = Grouppermission::where('role_id', 2)->get();
        $approversgroup = Grouppermission::where('role_id', 1)->get();
        // Retrieve the current counter value
        $counter = DB::table('record_numbers')->value('counter');

        // Generate the record number with leading zeros
        $recordNumber = str_pad($counter + 1, 5, '0', STR_PAD_LEFT);

        $user = User::all();

        return view('frontend.documents.create', compact(
            'departments',
            'documentTypes',
            'documentLanguages',
            'user',
            'reviewer',
            'approvers',
            'hods',
            'reviewergroup',
            'approversgroup',
            'trainer',
            'document',
            'users',
            'recordNumber',
            'division',
            'documentsubTypes'
        ));
    }

    // documentExportPDF
    public function documentExportPDF()
    {
        $documents = Document::all();
    }

    // documentExportEXCEL
    public function documentExportEXCEL()
    {
        return Excel::download(new DocumentsExport, 'documents.csv');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
       
        if ($request->submit == 'save') {

            $document = new Document();

            $division = SetDivision::where('user_id', Auth::id())->latest()->first();

            if (empty($request->division_id) && empty($request->process_id)) {
                $document->division_id = $division->division_id;
                $document->process_id = $division->process_id;
            } else {
                $document->division_id = $request->division_id;
                $document->process_id = $request->process_id;
            }

            $document->record = (DB::table('documents')->max('record') ?? 0) + 1;

            $document->originator_id = Auth::id();
            $document->legacy_number = $request->legacy_number;
            $document->document_name = $request->document_name;
            $document->short_description = $request->short_desc;
            $document->description = $request->description;
            // $document->stage = 1;
            // $document->status = Stage::where('id', 1)->value('name');

            $document->due_dateDoc = $request->due_dateDoc;
            $document->department_id = $request->department_id;
            $document->document_type_id = $request->document_type_id;
            $document->document_subtype_id = $request->document_subtype_id;
            $document->document_language_id = $request->document_language_id;
            $document->effective_date = $request->effective_date;
            $stageOneDocuments = ['SOP','FPS','IPS','CVS','RMS','PMS','PIAS','MFPS','MFPSTP','FPSTP','IPSTP','CVSTP','RMSTP','SPEC','STP','TDS','GTP'];

            if (in_array($document->document_type_id, $stageOneDocuments)) {
                $document->status = Stage::where('id', 1)->value('name');
                 $document->stage = 1;
            } else {
                $document->status = Stage::where('id', 11)->value('name');
                 $document->stage = 11;
            }

            //mfps
            $document->specification_mfps_no = $request->specification_mfps_no;
            $document->stp_mfps_no = $request->stp_mfps_no;

            $document->mfproduct_name = $request->mfproduct_name;
            $document->master_specification = $request->master_specification;
            //mfstp
            $document->specification_mfpstp_no = $request->specification_mfpstp_no;
            $document->stp_mfpstp_no = $request->stp_mfpstp_no;
            $document->mfpstp_specification = $request->mfpstp_specification;
            $document->product_name_mstp = $request->product_name_mstp;

            //tds
            $document->product_material_name = $request->product_material_name;
            $document->tds_no = $request->tds_no;
            $document->Reference_Standard = $request->Reference_Standard;
            $document->batch_no = $request->batch_no;
            $document->ar_no = $request->ar_no;
            $document->mfg_date = $request->mfg_date;
            $document->exp_date = $request->exp_date;
            $document->analysis_start_date = $request->analysis_start_date;
            $document->analysis_completion_date = $request->analysis_completion_date;
            $document->specification_no = $request->specification_no;
            $document->tds_remark = $request->tds_remark;
            $document->name_of_material_sample = $request->name_of_material_sample;
            $document->sample_reconcilation_batchNo = $request->sample_reconcilation_batchNo;
            $document->sample_reconcilation_arNo = $request->sample_reconcilation_arNo;
            $document->sample_quatity_received = $request->sample_quatity_received;
            $document->total_quantity_consumed = $request->total_quantity_consumed;
            $document->balance_quantity = $request->balance_quantity;
            $document->balance_quantity_destructed = $request->balance_quantity_destructed;

            $document->tds_name_code = $request->tds_name_code;
            $document->total_no_pages = $request->total_no_pages;

            $document->fps_specificationGrid = $request->fps_specificationGrid;
            $document->cvs_specificationGrid = $request->cvs_specificationGrid;
            $document->ips_specificationGrid = $request->ips_specificationGrid;


            // $document->effective_date = Carbon::parse($document->effective_date)->format('d-m-y');

            try {
                if ($request->effective_date) {
                    $next_review_date = Carbon::parse($request->effective_date)->addYears($request->review_period)->format('d-m-Y');
                    $document->next_review_date = $next_review_date;
                }
            } catch (\Exception $e) {
                //
            }

            $document->review_period = $request->review_period;
            $document->training_required = $request->training_required;
            $document->trainer = $request->trainer;
            $document->comments = $request->comments;
            $document->revision_type = $request->revision_type;
            $document->major = $request->major;
            $document->division_id = $request->division_id;

            $document->minor = $request->minor;
            $document->sop_type = $request->sop_type;
            $document->sop_type_short = $request->sop_type_short;


            $document->new_attachment_data_filed = $request->new_attachment_data_filed;
            $document->document_number_filed = $request->document_number_filed;
            /*
            |--------------------------------------------------------------------------
            | Generate Document Number
            |--------------------------------------------------------------------------
            */

            $document->document_number = $this->generateDocumentNumber($request->department_id, $request->document_type_id, $request->sop_type, $request->sop_type_short, $request->revised ?? 'No', $request->revised_doc);

            $document->base_document_number = $this->extractBaseDocumentNumber($document->document_number);

            $document->supersedes_no = null;
            $document->notify_to = json_encode($request->notify_to);

            $document->master_copy_number = $request->master_copy_number;
            $document->controlled_copy_number = $request->controlled_copy_number;
            $document->display_copy_number = $request->display_copy_number;
            $document->master_user_department = $request->master_user_department;
            $document->controlled_user_department = $request->controlled_user_department;
            $document->display_user_department = $request->display_user_department;


            // FPICVS SOP store
            $document->fsproduct_name = $request->fsproduct_name;
            $document->generic_name = $request->generic_name;
            $document->brand_name = $request->brand_name;
            $document->label_claim = $request->label_claim;
            $document->product_code = $request->product_code;
            $document->fsstorage_condition = $request->fsstorage_condition;
            $document->sample_quantity = $request->sample_quantity;
            $document->reserve_sample = $request->reserve_sample;
            $document->custom_sample = $request->custom_sample;
            $document->reference = $request->reference;
            $document->sampling_instructions = $request->sampling_instructions;
            $document->select_specification = $request->select_specification;
           //Cleaning Validation Specification
           $document->product_name_cvs = $request->product_name_cvs;
           $document->generic_name_cvs = $request->generic_name_cvs;
           $document->brand_name_cvs = $request->brand_name_cvs;
           $document->label_claim_cvs = $request->label_claim_cvs;
           $document->product_code_cvs = $request->product_code_cvs;
           $document->storage_condition_cvs = $request->storage_condition_cvs;
           $document->sample_quantity_cvs = $request->sample_quantity_cvs;
           $document->reserve_sample_cvs = $request->reserve_sample_cvs;
           $document->custom_sample_cvs = $request->custom_sample_cvs;
           $document->reference_cvs = $request->reference_cvs;
           $document->sampling_instructions_cvs = $request->sampling_instructions_cvs;

           $document->record_spec = $request->record_spec;
           $document->record_spec_gtp = $request->record_spec_gtp;
           $document->record_spec1 = $request->record_spec1;
           $document->record_spec2 = $request->record_spec2;
           $document->record_spec3 = $request->record_spec3;


           //Inprocess Validation specification
           $document->product_name_inps = $request->product_name_inps;
           $document->generic_name_inps = $request->generic_name_inps;
           $document->brand_name_inps = $request->brand_name_inps;
           $document->label_claim_inps = $request->label_claim_inps;
           $document->product_code_inps = $request->product_code_inps;
           $document->storage_condition_inps = $request->storage_condition_inps;
           $document->sample_quantity_inps = $request->sample_quantity_inps;
           $document->reserve_sample_inps = $request->reserve_sample_inps;
           $document->custom_sample_inps = $request->custom_sample_inps;
           $document->reference_inps = $request->reference_inps;
           $document->sampling_instructions_inps = $request->sampling_instructions_inps;

           //PIAS store

           $document->pia_name = $request->pia_name;
           $document->pia_name_code = $request->pia_name_code;


            // raw  material store
            $document->material_name = $request->material_name;
            $document->refrence_rms = $request->refrence_rms;
            
            $document->cas_no_row_material = $request->cas_no_row_material;
            $document->molecular_formula_row_material = $request->molecular_formula_row_material;
            $document->molecular_weight_row_material = $request->molecular_weight_row_material;
            $document->storage_condition_row_material = $request->storage_condition_row_material;
            $document->retest_period_row_material = $request->retest_period_row_material;
            $document->sampling_procedure_row_material = $request->sampling_procedure_row_material;
            $document->item_code_row_material = $request->item_code_row_material;
            $document->sample_quantity_row_material = $request->sample_quantity_row_material;
            $document->reserve_sample_quantity_row_material = $request->reserve_sample_quantity_row_material;
            $document->retest_sample_quantity_row_material = $request->retest_sample_quantity_row_material;
            $document->sampling_instructions_row_material = $request->sampling_instructions_row_material;
            $document->rawmaterials_specifications = $request->rawmaterials_specifications;

            //raw material stp
            $document->product_name_rawmstp = $request->product_name_rawmstp;
            $document->rawmaterials_testing = $request->rawmaterials_testing;

            $document->packing_material_name = $request->packing_material_name;
            $document->item_code = $request->item_code;
            $document->name_pack_material = $request->name_pack_material;
            $document->standard_pack = $request->standard_pack;
            $document->sampling_plan = $request->sampling_plan;
            $document->sampling_instruction = $request->sampling_instruction;
            $document->sample_analysis = $request->sample_analysis;
            $document->control_sample = $request->control_sample;
            $document->safety_precaution = $request->safety_precaution;
            $document->storage_condition = $request->storage_condition;
            $document->approved_vendor = $request->approved_vendor;
            $document->packingmaterial_specification = $request->packingmaterial_specification; 

            $document->stp_no = $request->stp_no;



            if ($request->has('attBatchNo')) {
                $document->attBatchNo = trim((string) $request->attBatchNo);
            }
            //$document->purpose = $request->purpose;

            if ($request->keywords) {
                $document->keywords = implode(',', $request->keywords);
            }

            // if ($request->notify_to) {
            //     $document->notify_to = implode(',', $request->notify_to);
            // }
            if ($request->reference_record) {
                $document->reference_record = implode(',', $request->reference_record);
            }


             // format air and nitrogen protocal attachment

             if (!empty($request->ForComANiGasProtocolfile_attach)) {
                $files = [];
                if ($request->hasfile('ForComANiGasProtocolfile_attach')) {
                    foreach ($request->file('ForComANiGasProtocolfile_attach') as $file) {

                        // $name = $request->name . 'ForComANiGasProtocolfile_attach' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'ForComANiGasProtocolfile_attach' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                }
                $document->ForComANiGasProtocolfile_attach = json_encode($files);
                
            }

           ///////////////////////////////////////////// New changes /////////////////////////////////////////////////

           if (!empty($request->QualificationProtocol_data_filed)) {
                $files = [];
                if ($request->hasfile('QualificationProtocol_data_filed')) {
                    foreach ($request->file('QualificationProtocol_data_filed') as $file) {

                        // $name = $request->name . 'QualificationProtocol_data_filed' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'QualificationProtocol_data_filed' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->QualificationProtocol_data_filed = json_encode($files);
                }
            }



              if (!empty($request->QualificationReport_data_filed)) {
                $files = [];
                if ($request->hasfile('QualificationReport_data_filed')) {
                    foreach ($request->file('QualificationReport_data_filed') as $file) {

                        // $name = $request->name . 'QualificationReport_data_filed' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'QualificationReport_data_filed' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->QualificationReport_data_filed = json_encode($files);
                }
            }


              if (!empty($request->Otherdata_data_filed)) {
                $files = [];
                if ($request->hasfile('Otherdata_data_filed')) {
                    foreach ($request->file('Otherdata_data_filed') as $file) {

                        // $name = $request->name . 'Otherdata_data_filed' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'Otherdata_data_filed' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->Otherdata_data_filed = json_encode($files);
                }
            }



             if (!empty($request->compressed_air_sys_protocol)) {
                $files = [];
                if ($request->hasfile('compressed_air_sys_protocol')) {
                    foreach ($request->file('compressed_air_sys_protocol') as $file) {

                        // $name = $request->name . 'compressed_air_sys_protocol' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'compressed_air_sys_protocol' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->compressed_air_sys_protocol = json_encode($files);
                }
            }


             if (!empty($request->compressed_air_sys_report)) {
                $files = [];
                if ($request->hasfile('compressed_air_sys_report')) {
                    foreach ($request->file('compressed_air_sys_report') as $file) {

                        // $name = $request->name . 'compressed_air_sys_report' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'compressed_air_sys_report' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->compressed_air_sys_report = json_encode($files);
                }
            }






           //////////////////////////////////////////new changes////////////////////////////////////////////



                       // packing validation report attachnemnt

            if (!empty($request->PacValRepfile_attach)) {
                $files = [];
                if ($request->hasfile('PacValRepfile_attach')) {
                    foreach ($request->file('PacValRepfile_attach') as $file) {

                        // $name = $request->name . 'PacValRepfile_attach' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'PacValRepfile_attach' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->PacValRepfile_attach = json_encode($files);
                }
            }

              // Hold Time Study  report attachnemnt

              if (!empty($request->HolTimSutRepfile_attach)) {
                $files = [];
                if ($request->hasfile('HolTimSutRepfile_attach')) {
                    foreach ($request->file('HolTimSutRepfile_attach') as $file) {

                        // $name = $request->name . 'HolTimSutRepfile_attach' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'HolTimSutRepfile_attach' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->HolTimSutRepfile_attach = json_encode($files);
                }
            }

             // Tmperature Mapping protocal cum report attachnemnt

             if (!empty($request->TemMapProCumRepfile_attach)) {
                $files = [];
                if ($request->hasfile('TemMapProCumRepfile_attach')) {
                    foreach ($request->file('TemMapProCumRepfile_attach') as $file) {

                        // $name = $request->name . 'TemMapProCumRepfile_attach' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'TemMapProCumRepfile_attach' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->TemMapProCumRepfile_attach = json_encode($files);
                }
            }

            // bill of matrial tabs
            if (!empty($request->billMatrial)) {
                $files = [];
                if ($request->hasfile('billMatrial')) {
                    foreach ($request->file('billMatrial') as $file) {

                        // $name = $request->name . 'billMatrial' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'billMatrial' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->billMatrial = json_encode($files);
                }
            }

             // batch of matrial bmr tabs  of matrial tabs
             if (!empty($request->batchManufacturingBmr)) {
                $files = [];
                if ($request->hasfile('batchManufacturingBmr')) {
                    foreach ($request->file('batchManufacturingBmr') as $file) {

                        // $name = $request->name . 'batchManufacturingBmr' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'batchManufacturingBmr' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->batchManufacturingBmr = json_encode($files);
                }
            }

            ///// Batch Packing Record

              if (!empty($request->batchPackingRecordBpr)) {
                $files = [];
                if ($request->hasfile('batchPackingRecordBpr')) {
                    foreach ($request->file('batchPackingRecordBpr') as $file) {

                        // $name = $request->name . 'batchPackingRecordBpr' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'batchPackingRecordBpr' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->batchPackingRecordBpr = json_encode($files);
                }
            }

            // Master Formula Recrd  tabs  of matrial tabs
            if (!empty($request->MasterFormulaRecordBMR)) {
                $files = [];
                if ($request->hasfile('MasterFormulaRecordBMR')) {
                    foreach ($request->file('MasterFormulaRecordBMR') as $file) {

                        // $name = $request->name . 'MasterFormulaRecordBMR' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'MasterFormulaRecordBMR' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->MasterFormulaRecordBMR = json_encode($files);
                }
            }

            // Master Paxking Recrd  tabs  of matrial tabs
            if (!empty($request->MasterPackingRecord)) {
                $files = [];
                if ($request->hasfile('MasterPackingRecord')) {
                    foreach ($request->file('MasterPackingRecord') as $file) {

                        // $name = $request->name . 'MasterPackingRecord' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'MasterPackingRecord' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->MasterPackingRecord = json_encode($files);
                }
            }

              // Site Master Fileatt  tabs  of matrial tabs
              if (!empty($request->SiteMasterFileatt)) {
                $files = [];
                if ($request->hasfile('SiteMasterFileatt')) {
                    foreach ($request->file('SiteMasterFileatt') as $file) {

                        // $name = $request->name . 'SiteMasterFileatt' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'SiteMasterFileatt' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->SiteMasterFileatt = json_encode($files);
                }
            }

             // Process validation Protocol tabs of matrial tabs
             if (!empty($request->ProValProtocol)) {
                $files = [];
                if ($request->hasfile('ProValProtocol')) {
                    foreach ($request->file('ProValProtocol') as $file) {

                        // $name = $request->name . 'ProValProtocol' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'ProValProtocol' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }

                $document->ProValProtocol = json_encode($files);
                }
            }

            if ($request->hasfile('attach_draft_doocument')) {

                $image = $request->file('attach_draft_doocument');

                $ext = $image->getClientOriginalExtension();

                $image_name = date('y-m-d') . '-' . rand() . '.' . $ext;

                $image->move('upload/document/', $image_name);

                $document->attach_draft_doocument = $image_name;
            }

            if ($request->hasfile('attach_effective_docuement')) {

                $image = $request->file('attach_effective_docuement');

                $ext = $image->getClientOriginalExtension();

                $image_name = date('y-m-d') . '-' . rand() . '.' . $ext;

                $image->move('upload/document/', $image_name);

                $document->attach_effective_docuement = $image_name;
            }

            // $document->revision_summary = $request->revision_summary;
            if (!empty($request->reviewers)) {
                $document->reviewers = implode(',', $request->reviewers);
            }
            if (!empty($request->approvers)) {
                $document->approvers = implode(',', $request->approvers);
            }
            if (!empty($request->hods)) {
                $document->hods = implode(',', $request->hods);
            }
            if (!empty($request->reviewers_group)) {
                $document->reviewers_group = implode(',', $request->reviewers_group);
            }
            if (!empty($request->approver_group)) {
                $document->approver_group = implode(',', $request->approver_group);
            }
            $document->save();

            // Grid here
            $tds_id = $document->id;
            $employeeJobGrid = TDSDocumentGrid::where(['tds_id' => $tds_id, 'identifier' => 'summaryResult'])->firstOrNew();
            $employeeJobGrid->tds_id = $tds_id;
            $employeeJobGrid->identifier = 'summaryResult';
            $employeeJobGrid->data = json_encode($request->summaryResult);
            $employeeJobGrid->save();

            $employeeJobGrid = TDSDocumentGrid::where(['tds_id' => $tds_id, 'identifier' => 'sampleReconcilation'])->firstOrNew();
            $employeeJobGrid->tds_id = $tds_id;
            $employeeJobGrid->identifier = 'sampleReconcilation';
            $employeeJobGrid->data = json_encode($request->sampleReconcilation);
            $employeeJobGrid->save();


            DocumentService::update_document_numbers();

            if ($document) {
                DocumentService::handleDistributionGrid($document, $request->distribution);
            }

            // Retrieve the current counter value
            $counter = DB::table('record_numbers')->value('counter');

            // Generate the record number with leading zeros
            $recordNumber = str_pad($counter, 5, '0', STR_PAD_LEFT);

            // Increment the counter value
            $newCounter = $counter + 1;
            DB::table('record_numbers')->update(['counter' => $newCounter]);
            if (!empty($request->keywords)) {
                foreach ($request->keywords as $key) {
                    $keyword = new Keyword();
                    $keyword->user_id = Auth::user()->id;
                    $keyword->document_id = $document->id;
                    $keyword->keyword = $key;
                    $keyword->save();
                }
            }
            if ($request->training_required == 'yes') {
                $trainning = new DocumentTraining();
                $trainning->document_id = $document->id;
                $trainning->trainer = $request->trainer;
                $trainning->cbt = $request->cbt;
                $trainning->type = $request->type;
                $trainning->comments = $request->comments;
                $trainning->save();
            }

            $annexure = new Annexure();
            $annexure->document_id = $document->id;
            if (!empty($request->serial_number)) {
                $annexure->sno = serialize($request->serial_number);
            }
            if (!empty($request->annexure_number)) {
                $annexure->annexure_no = serialize($request->annexure_number);
            }
            if (!empty($request->annexure_data)) {
                $annexure->annexure_title = serialize($request->annexure_data);
            }
            $annexure->save();

            $content = new DocumentContent();
            $content->document_id = $document->id;
            $content->purpose = $request->purpose;
            $content->scope = $request->scope;
            $content->procedure = $request->procedure;
            $content->revision_summary = $request->revision_summary;
            $content->safety_precautions = $request->safety_precautions;
            $content->hod_comments = $request->hod_comments;

            //gtp
            $content->gtp_product_material_name = $request->gtp_product_material_name;
            $content->gtp_test = $request->gtp_test;

            //tds
            $content->tds_result = $request->tds_result;
            $content->tds_test_wise = $request->tds_test_wise;


            //PRVProtocol
            $content->generic_prvp = $request->generic_prvp;
            $content->prvp_product_code = $request->prvp_product_code;
            $content->prvp_std_batch = $request->prvp_std_batch;
            $content->prvp_category = $request->prvp_category;
            $content->prvp_label_claim = $request->prvp_label_claim;
            $content->prvp_market = $request->prvp_market;
            $content->prvp_shelf_life = $request->prvp_shelf_life;
            $content->prvp_bmr_no = $request->prvp_bmr_no;
            $content->prvp_mfr_no = $request->prvp_mfr_no;

            $content->prvp_purpose = $request->prvp_purpose;
            $content->prvp_scope = $request->prvp_scope;
            $content->reason_validation = $request->reason_validation;
            $content->validation_po_prvp = $request->validation_po_prvp;
            $content->description_sop_prvp = $request->description_sop_prvp;
            $content->prvp_procedure = $request->prvp_procedure;


            // packing validation repo kp
            $content->generic_PacValRep = $request->generic_PacValRep;
            $content->PacValRep_product_code = $request->PacValRep_product_code;
            $content->PacValRep_std_batch = $request->PacValRep_std_batch;
            $content->PacValRep_category = $request->PacValRep_category;
            $content->PacValRep_label_claim = $request->PacValRep_label_claim;
            $content->PacValRep_market = $request->PacValRep_market;
            $content->PacValRep_shelf_life = $request->PacValRep_shelf_life;
            $content->PacValRep_bmr_no = $request->PacValRep_bmr_no;
            $content->PacValRep_mpr_no = $request->PacValRep_mpr_no;


            // htsp
            $content->htsp_purpose = $request->htsp_purpose;
            $content->htsp_scope = $request->htsp_scope;

            // pvp
            $content->pvp_purpose = $request->pvp_purpose;
            $content->pvp_scope = $request->pvp_scope;


            $content->product_name_fpstp = $request->product_name_fpstp;
            $content->fpstp_testfield = $request->fpstp_testfield;
            $content->product_name_ipstp = $request->product_name_ipstp;
            $content->ipstp_testfield = $request->ipstp_testfield;
            $content->product_name_cvstp = $request->product_name_cvstp;
            $content->cvstp_testfield = $request->cvstp_testfield;

             //study report
            $content->study_purpose = $request->study_purpose;
            $content->study_scope = $request->study_scope;
            $content->study_attachments = $request->study_attachments;

            // study protocol
            $content->stprotocol_purpose = $request->stprotocol_purpose;
            $content->stprotocol_scope = $request->stprotocol_scope;

            //Equipment hold time study

            $content->equipment_objective = $request->equipment_objective;
            $content->equipment_scope = $request->equipment_scope;
            $content->equipment_purpose = $request->equipment_purpose;





            if ($request->has('hod_attachments') && $request->hasFile('hod_attachments')) {
                $files = [];

                foreach ($request->file('hod_attachments') as $file) {
                    // $name = $request->name . '-hod_attachments' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'hod_attachments' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

                $content->hod_attachments = json_encode($files);
            }


            // ----------- process validation interim report  start--------------------------

            $content->pvir_dosage_form = $request->pvir_dosage_form;
            $content->pvir_process_validation_interim_report = $request->pvir_process_validation_interim_report;
            $content->pvir_product_name = $request->pvir_product_name;
            $content->pvir_report_no = $request->pvir_report_no;
            $content->pvir_batch_no = $request->pvir_batch_no;
            $content->generic_pvir = $request->generic_pvir;
            $content->pvir_product_code = $request->pvir_product_code;
            $content->pvir_std_batch = $request->pvir_std_batch;
            $content->pvir_category = $request->pvir_category;
            $content->pvir_label_claim = $request->pvir_label_claim;
            $content->pvir_market = $request->pvir_market;
            $content->pvir_shelf_life = $request->pvir_shelf_life;
            $content->pvir_bmr_no = $request->pvir_bmr_no;
            $content->pvir_mfr_no = $request->pvir_mfr_no;


            if (!empty($request->pvir_attachment)) {
                $files = [];
                if ($request->hasfile('pvir_attachment')) {
                    foreach ($request->file('pvir_attachment') as $file) {
                        // $name = $request->name . 'pvir_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'pvir_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }
                }
                $content->pvir_attachment = json_encode($files);
            }

            //Equipment hold time study protocol

            $content->eqp_approval = $request->eqp_approval;
            $content->eqp_objective = $request->eqp_objective;
            $content->eqp_scope = $request->eqp_scope;


            if (!empty($request->eqpresponsibility)) {
                $content->eqpresponsibility = serialize($request->eqpresponsibility);
            }
            if (!empty($request->eqpdetails)) {
                $content->eqpdetails = serialize($request->eqpdetails);
            }

            if (!empty($request->eqpsampling)) {
                $content->eqpsampling = serialize($request->eqpsampling);
            }

            if (!empty($request->Samplingprocedure)) {
                $content->Samplingprocedure = serialize($request->Samplingprocedure);
            }

            if (!empty($request->AcceptenceCriteria)) {
                $content->AcceptenceCriteria = serialize($request->AcceptenceCriteria);
            }

            if (!empty($request->EnvironmentalConditions)) {
                $content->EnvironmentalConditions = serialize($request->EnvironmentalConditions);
            }

            if (!empty($request->eqpdetailsdeviation)) {
                $content->eqpdetailsdeviation = serialize($request->eqpdetailsdeviation);
            }

            if (!empty($request->eqpdetailschangecontrol)) {
                $content->eqpdetailschangecontrol = serialize($request->eqpdetailschangecontrol);
            }

            if (!empty($request->eqpdetailssummary)) {
                $content->eqpdetailssummary = serialize($request->eqpdetailssummary);
            }

            if (!empty($request->eqpdetailsconclusion)) {
                $content->eqpdetailsconclusion = serialize($request->eqpdetailsconclusion);
            }

            if (!empty($request->eqpdetailstraining)) {
                $content->eqpdetailstraining = serialize($request->eqpdetailstraining);
            }


            //Format For Compressed Air And Nitrogen Gas System Report

            $content->format_approval = $request->format_approval;
            $content->format_objective = $request->format_objective;
            $content->format_scope = $request->format_scope;
            if (!empty($request->formatidentification)) {
                $content->formatidentification = serialize($request->formatidentification);
            }

            if (!empty($request->executiontteam)) {
                $content->executiontteam = serialize($request->executiontteam);
            }

            if (!empty($request->formatdocuments)) {
                $content->formatdocuments = serialize($request->formatdocuments);
            }

            if (!empty($request->revalidationtype)) {
                $content->revalidationtype = serialize($request->revalidationtype);
            }
            if (!empty($request->RevalidationCriteria)) {
                $content->RevalidationCriteria = serialize($request->RevalidationCriteria);
            }

            if (!empty($request->generalconsideration)) {
                $content->generalconsideration = serialize($request->generalconsideration);
            }


            if (!empty($request->precautions)) {
                $content->precautions = serialize($request->precautions);
            }

            if (!empty($request->calibrationstatus)) {
                $content->calibrationstatus = serialize($request->calibrationstatus);
            }


            if (!empty($request->testobservation)) {
                $content->testobservation = serialize($request->testobservation);
            }

            if (!empty($request->formatannexure)) {
                $content->formatannexure = serialize($request->formatannexure);
            }

            if (!empty($request->formatdeviation)) {
                $content->formatdeviation = serialize($request->formatdeviation);
            }

            if (!empty($request->formatcc)) {
                $content->formatcc = serialize($request->formatcc);
            }

            if (!empty($request->formatsummary)) {
                $content->formatsummary = serialize($request->formatsummary);
            }

            if (!empty($request->formatconclusion)) {
                $content->formatconclusion = serialize($request->formatconclusion);
            }

            if (!empty($request->critical_pvir)) {
                $content->critical_pvir = serialize($request->critical_pvir);
            }
            if (!empty($request->In_process_data_pvir)) {
                $content->In_process_data_pvir = serialize($request->In_process_data_pvir);
            }

            if (!empty($request->various_stages_pvir)) {
                $content->various_stages_pvir = serialize($request->various_stages_pvir);
            }

            if (!empty($request->deviation_pvir)) {
                $content->deviation_pvir = serialize($request->deviation_pvir);
            }

            if (!empty($request->change_controlpvir)) {
                $content->change_controlpvir = serialize($request->change_controlpvir);
            }

            if (!empty($request->Summary_pvir)) {
                $content->Summary_pvir = serialize($request->Summary_pvir);
            }
            if (!empty($request->conclusion_pvir)) {
                $content->conclusion_pvir = serialize($request->conclusion_pvir);
            }
            if (!empty($request->report_approvalpvir)) {
                $content->report_approvalpvir = serialize($request->report_approvalpvir);
            }


            if (!empty($request->euipmentresponsibility)) {
                $content->euipmentresponsibility = serialize($request->euipmentresponsibility);
            }

            if (!empty($request->eqpAnalyticalReport)) {
                $content->eqpAnalyticalReport = serialize($request->eqpAnalyticalReport);
            }

            if (!empty($request->eqpdeviation)) {
                $content->eqpdeviation = serialize($request->eqpdeviation);
            }


            if (!empty($request->eqpchangecontrol)) {
                $content->eqpchangecontrol = serialize($request->eqpchangecontrol);
            }

            if (!empty($request->eqpsummary)) {
                $content->eqpsummary = serialize($request->eqpsummary);
            }

            if (!empty($request->eqpconclusion)) {
                $content->eqpconclusion = serialize($request->eqpconclusion);
            }

            if (!empty($request->eqpreportapproval)) {
                $content->eqpreportapproval = serialize($request->eqpreportapproval);
            }

            if (!empty($request->stresponsibility)) {
                $content->stresponsibility = serialize($request->stresponsibility);
            }

            if (!empty($request->stdefination)) {
                $content->stdefination = serialize($request->stdefination);
            }

            if (!empty($request->streferences)) {
                $content->streferences = serialize($request->streferences);
            }

            if (!empty($request->stbackground)) {
                $content->stbackground = serialize($request->stbackground);
            }

            if (!empty($request->stassessment)) {
                $content->stassessment = serialize($request->stassessment);
            }

            if (!empty($request->ststrategy)) {
                $content->ststrategy = serialize($request->ststrategy);
            }

            if (!empty($request->stsummary)) {
                $content->stsummary = serialize($request->stsummary);
            }

            if (!empty($request->stconclusion)) {
                $content->stconclusion = serialize($request->stconclusion);
            }

            if (!empty($request->stannexure)) {
                $content->stannexure = serialize($request->stannexure);
            }
            if (!empty($request->Referencedocunum)) {
                $content->Referencedocunum = serialize($request->Referencedocunum);
            }


            if (!empty($request->responsibilities)) {
                $content->responsibilities = serialize($request->responsibilities);
            }

            if (!empty($request->referencesss)) {
                $content->referencesss = serialize($request->referencesss);
            }

            if (!empty($request->assessment)) {
                $content->assessment = serialize($request->assessment);
            }

            if (!empty($request->strategy)) {
                $content->strategy = serialize($request->strategy);
            }

            if (!empty($request->summary_and_findings)) {
                $content->summary_and_findings = serialize($request->summary_and_findings);
            }

            if (!empty($request->conclusion_and_recommendations)) {
                $content->conclusion_and_recommendations = serialize($request->conclusion_and_recommendations);
            }

            if (!empty($request->materials_and_equipments)) {
                $content->materials_and_equipments = serialize($request->materials_and_equipments);
            }
            if (!empty($request->responsibility)) {
                $content->responsibility = serialize($request->responsibility);
            }
            if (!empty($request->accountability)) {
                $content->accountability = serialize($request->accountability);
            }
            if (!empty($request->abbreviation)) {
                $content->abbreviation = serialize($request->abbreviation);
            }
            if (!empty($request->defination)) {
                $content->defination = serialize($request->defination);
            }
            if (!empty($request->reporting)) {
                $content->reporting = serialize($request->reporting);
            }
            if (!empty($request->references)) {
                $content->references = serialize($request->references);
            }
            if (!empty($request->ann)) {
                $content->ann = serialize($request->ann);
            }

        // temperture mapping tabs datafileds store
        if (!empty($request->ProtocolApproval_TemperMap)) {
            $content->ProtocolApproval_TemperMap = serialize($request->ProtocolApproval_TemperMap);
        }
        if (!empty($request->Objective_TemperMap)) {
            $content->Objective_TemperMap = serialize($request->Objective_TemperMap);
        }
        if (!empty($request->Scope_TemperMap)) {
            $content->Scope_TemperMap = serialize($request->Scope_TemperMap);
        }
        if (!empty($request->AreaValidated_TemperMap)) {
            $content->AreaValidated_TemperMap = serialize($request->AreaValidated_TemperMap);
        }
        if (!empty($request->ValidationTeamResponsibilities_TemperMap)) {
            $content->ValidationTeamResponsibilities_TemperMap = serialize($request->ValidationTeamResponsibilities_TemperMap);
        }
        if (!empty($request->Reference_TemperMap)) {
            $content->Reference_TemperMap = serialize($request->Reference_TemperMap);
        }
        if (!empty($request->DocumentFollowed_TemperMap)) {
            $content->DocumentFollowed_TemperMap = serialize($request->DocumentFollowed_TemperMap);
        }
        if (!empty($request->StudyRationale_TemperMap)) {
            $content->StudyRationale_TemperMap = serialize($request->StudyRationale_TemperMap);
        }
        if (!empty($request->Procedure_TemperMap)) {
            $content->Procedure_TemperMap = serialize($request->Procedure_TemperMap);
        }
        if (!empty($request->CriteriaRevalidation_TemperMap)) {
            $content->CriteriaRevalidation_TemperMap = serialize($request->CriteriaRevalidation_TemperMap);
        }
        if (!empty($request->MaterialDocumentRequired_TemperMap)) {
            $content->MaterialDocumentRequired_TemperMap = serialize($request->MaterialDocumentRequired_TemperMap);
        }
        if (!empty($request->AcceptanceCriteria_TemperMap)) {
            $content->AcceptanceCriteria_TemperMap = serialize($request->AcceptanceCriteria_TemperMap);
        }
        if (!empty($request->TypeofValidation_TemperMap)) {
            $content->TypeofValidation_TemperMap = serialize($request->TypeofValidation_TemperMap);
        }
        if (!empty($request->ObservationResult_TemperMap)) {
            $content->ObservationResult_TemperMap = serialize($request->ObservationResult_TemperMap);
        }
        if (!empty($request->Abbreviations_TemperMap)) {
            $content->Abbreviations_TemperMap = serialize($request->Abbreviations_TemperMap);
        }
        if (!empty($request->DeviationAny_TemperMap)) {
            $content->DeviationAny_TemperMap = serialize($request->DeviationAny_TemperMap);
        }
        if (!empty($request->ChangeControl_TemperMap)) {
            $content->ChangeControl_TemperMap = serialize($request->ChangeControl_TemperMap);
        }
        if (!empty($request->Summary_TemperMap)) {
            $content->Summary_TemperMap = serialize($request->Summary_TemperMap);
        }
        if (!empty($request->Conclusion_TemperMap)) {
            $content->Conclusion_TemperMap = serialize($request->Conclusion_TemperMap);
        }
        if (!empty($request->AttachmentList_TemperMap)) {
            $content->AttachmentList_TemperMap = serialize($request->AttachmentList_TemperMap);
        }
        if (!empty($request->PostApproval_TemperMap)) {
            $content->PostApproval_TemperMap = serialize($request->PostApproval_TemperMap);
        }


        // ----------------Start-------packing validation rwport tABS store -------------------

        if (!empty($request->Purpose_PaVaReKp)) {
            $content->Purpose_PaVaReKp = serialize($request->Purpose_PaVaReKp);
        }
        if (!empty($request->Scope_PaVaReKp)) {
            $content->Scope_PaVaReKp = serialize($request->Scope_PaVaReKp);
        }
        if (!empty($request->BatchDetails_PaVaReKp)) {
            $content->BatchDetails_PaVaReKp = serialize($request->BatchDetails_PaVaReKp);
        }
        if (!empty($request->ReferenceDocument_PaVaReKp)) {
            $content->ReferenceDocument_PaVaReKp = serialize($request->ReferenceDocument_PaVaReKp);
        }
        if (!empty($request->PackingMaterialApprovalVendDeat_PaVaReKp)) {
            $content->PackingMaterialApprovalVendDeat_PaVaReKp = serialize($request->PackingMaterialApprovalVendDeat_PaVaReKp);
        }
        if (!empty($request->UsedEquipmentCalibrationQualiSta_PaVaReKp)) {
            $content->UsedEquipmentCalibrationQualiSta_PaVaReKp = serialize($request->UsedEquipmentCalibrationQualiSta_PaVaReKp);
        }
        if (!empty($request->ResultOfPacking_PaVaReKp)) {
            $content->ResultOfPacking_PaVaReKp = serialize($request->ResultOfPacking_PaVaReKp);
        }
        if (!empty($request->CriticalProcessParameters_PaVaReKp)) {
            $content->CriticalProcessParameters_PaVaReKp = serialize($request->CriticalProcessParameters_PaVaReKp);
        }
        if (!empty($request->yield_PaVaReKp)) {
            $content->yield_PaVaReKp = serialize($request->yield_PaVaReKp);
        }
        if (!empty($request->HoldTimeStudy_PaVaReKp)) {
            $content->HoldTimeStudy_PaVaReKp = serialize($request->HoldTimeStudy_PaVaReKp);
        }
        if (!empty($request->CleaningValidation_PaVaReKp)) {
            $content->CleaningValidation_PaVaReKp = serialize($request->CleaningValidation_PaVaReKp);
        }
        if (!empty($request->StabilityStudy_PaVaReKp)) {
            $content->StabilityStudy_PaVaReKp = serialize($request->StabilityStudy_PaVaReKp);
        }
        if (!empty($request->DeviationIfAny_PaVaReKp)) {
            $content->DeviationIfAny_PaVaReKp = serialize($request->DeviationIfAny_PaVaReKp);
        }
        if (!empty($request->ChangeControlifany_PaVaReKp)) {
            $content->ChangeControlifany_PaVaReKp = serialize($request->ChangeControlifany_PaVaReKp);
        }
        if (!empty($request->Summary_PaVaReKp)) {
            $content->Summary_PaVaReKp = serialize($request->Summary_PaVaReKp);
        }
        if (!empty($request->Conclusion_PaVaReKp)) {
            $content->Conclusion_PaVaReKp = serialize($request->Conclusion_PaVaReKp);
        }
        if (!empty($request->ProposedParameters_PaVaReKp)) {
            $content->ProposedParameters_PaVaReKp = serialize($request->ProposedParameters_PaVaReKp);
        }

        if (!empty($request->ReportApproval_PaVaReKp)) {
            $content->ReportApproval_PaVaReKp = serialize($request->ReportApproval_PaVaReKp);
        }
        // ---------------END--------packing validation rwport tABS store -------------------

        // ---------------start--------Format air and nitrogen es systs protocal tABS store -------------------


        if (!empty($request->Protocolapproval_FoCompAaNirogenkp)) {
            $content->Protocolapproval_FoCompAaNirogenkp = serialize($request->Protocolapproval_FoCompAaNirogenkp);
        }
        if (!empty($request->Objective_FoCompAaNirogenkp)) {
            $content->Objective_FoCompAaNirogenkp = serialize($request->Objective_FoCompAaNirogenkp);
        }
        if (!empty($request->Purpose_FoCompAaNirogenkp)) {
            $content->Purpose_FoCompAaNirogenkp = serialize($request->Purpose_FoCompAaNirogenkp);
        }
        if (!empty($request->Scope_FoCompAaNirogenkp)) {
            $content->Scope_FoCompAaNirogenkp = serialize($request->Scope_FoCompAaNirogenkp);
        }
        if (!empty($request->ExcutionTeamResp_FoCompAaNirogenkp)) {
            $content->ExcutionTeamResp_FoCompAaNirogenkp = serialize($request->ExcutionTeamResp_FoCompAaNirogenkp);
        }
        if (!empty($request->Abbreviations_FoCompAaNirogenkp)) {
            $content->Abbreviations_FoCompAaNirogenkp = serialize($request->Abbreviations_FoCompAaNirogenkp);
        }
        if (!empty($request->EquipmentSystemIde_FoCompAaNirogenkp)) {
            $content->EquipmentSystemIde_FoCompAaNirogenkp = serialize($request->EquipmentSystemIde_FoCompAaNirogenkp);
        }
        if (!empty($request->DocumentFollowed_FoCompAaNirogenkp)) {
            $content->DocumentFollowed_FoCompAaNirogenkp = serialize($request->DocumentFollowed_FoCompAaNirogenkp);
        }
        if (!empty($request->GenralConsPre_FoCompAaNirogenkp)) {
            $content->GenralConsPre_FoCompAaNirogenkp = serialize($request->GenralConsPre_FoCompAaNirogenkp);
        }
        if (!empty($request->RevalidCrite_FoCompAaNirogenkp)) {
            $content->RevalidCrite_FoCompAaNirogenkp = serialize($request->RevalidCrite_FoCompAaNirogenkp);
        }
        if (!empty($request->Precautions_FoCompAaNirogenkp)) {
            $content->Precautions_FoCompAaNirogenkp = serialize($request->Precautions_FoCompAaNirogenkp);
        }
        if (!empty($request->RevalidProcess_FoCompAaNirogenkp)) {
            $content->RevalidProcess_FoCompAaNirogenkp = serialize($request->RevalidProcess_FoCompAaNirogenkp);
        }
        if (!empty($request->AcceptanceCrite_FoCompAaNirogenkp)) {
            $content->AcceptanceCrite_FoCompAaNirogenkp = serialize($request->AcceptanceCrite_FoCompAaNirogenkp);
        }
        if (!empty($request->Annexure_FoCompAaNirogenkp)) {
            $content->Annexure_FoCompAaNirogenkp = serialize($request->Annexure_FoCompAaNirogenkp);
        }


        // hold sutdy time report tabs store
        if (!empty($request->Purpose_HoTiStRe)) {
            $content->Purpose_HoTiStRe = serialize($request->Purpose_HoTiStRe);
        }
        if (!empty($request->Scope_HoTiStRe)) {
            $content->Scope_HoTiStRe = serialize($request->Scope_HoTiStRe);
        }
        if (!empty($request->BatchDetails_HoTiStRe)) {
            $content->BatchDetails_HoTiStRe = serialize($request->BatchDetails_HoTiStRe);
        }
        if (!empty($request->ReferenceDocument_HoTiStRe)) {
            $content->ReferenceDocument_HoTiStRe = serialize($request->ReferenceDocument_HoTiStRe);
        }
        if (!empty($request->ResultBulkStage_HoTiStRe)) {
            $content->ResultBulkStage_HoTiStRe = serialize($request->ResultBulkStage_HoTiStRe);
        }
        if (!empty($request->DeviationIfAny_HoTiStRe)) {
            $content->DeviationIfAny_HoTiStRe = serialize($request->DeviationIfAny_HoTiStRe);
        }
        if (!empty($request->Summary_HoTiStRe)) {
            $content->Summary_HoTiStRe = serialize($request->Summary_HoTiStRe);
        }
        if (!empty($request->Conclusion_HoTiStRe)) {
            $content->Conclusion_HoTiStRe = serialize($request->Conclusion_HoTiStRe);
        }
        if (!empty($request->ReportApproval_HoTiStRe)) {
            $content->ReportApproval_HoTiStRe = serialize($request->ReportApproval_HoTiStRe);
        }


        //-----------------------Process Validation Report---------------------------------------

            $content->generic_pvr = $request->generic_pvr;
            $content->product_code_pvr = $request->product_code_pvr;
            $content->std_batch_pvr = $request->std_batch_pvr;
            $content->category_pvr = $request->category_pvr;
            $content->label_claim_pvr = $request->label_claim_pvr;

            $content->market_pvr = $request->market_pvr;
            $content->shelf_life_pvr = $request->shelf_life_pvr;
            $content->bmr_no_pvr = $request->bmr_no_pvr;
            $content->mfr_no_pvr = $request->mfr_no_pvr;


            // ----------- Annexure I-Gxp Assessment start--------------------------

            if (!empty($request->annex_I_gxp_attachment)) {
                $files = [];
                if ($request->hasfile('annex_I_gxp_attachment')) {
                    foreach ($request->file('annex_I_gxp_attachment') as $file) {
                        // $name = $request->name . 'annex_I_gxp_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'annex_I_gxp_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }
                }
                $content->annex_I_gxp_attachment = json_encode($files);
            }

        // ----------- Annexure I-Gxp Assessment end--------------------------

          // ----------- Annexure II-Initial Risk Assessment start--------------------------

          if (!empty($request->annex_II_risk_attachment)) {
            $files = [];
            if ($request->hasfile('annex_II_risk_attachment')) {
                foreach ($request->file('annex_II_risk_attachment') as $file) {
                    // $name = $request->name . 'annex_II_risk_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'annex_II_risk_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }
            $content->annex_II_risk_attachment = json_encode($files);
        }

        // ----------- Annexure II-Initial Risk Assessment end--------------------------

        // ----------- Annexure III-ERES Assessment start--------------------------

     if (!empty($request->annex_III_eres_attachment)) {
        $files = [];
        if ($request->hasfile('annex_III_eres_attachment')) {
            foreach ($request->file('annex_III_eres_attachment') as $file) {
                // $name = $request->name . 'annex_III_eres_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                $name = $request->name . 'annex_III_eres_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move('upload/', $name);
                $files[] = $name;
            }
        }
        $content->annex_III_eres_attachment = json_encode($files);
            }

            // ----------- Annexure III-ERES Assessment end--------------------------

            // ----------- Annexure IV-Validation Plan start--------------------------

            if (!empty($request->annex_IV_plan_attachment)) {
                $files = [];
                if ($request->hasfile('annex_IV_plan_attachment')) {
                    foreach ($request->file('annex_IV_plan_attachment') as $file) {
                        // $name = $request->name . 'annex_IV_plan_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'annex_IV_plan_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }
                }
                $content->annex_IV_plan_attachment = json_encode($files);
            }

            // ----------- Annexure IV-Validation Plan end--------------------------

            // ----------- Annexure V-User Requirements Specification start--------------------------

            if (!empty($request->annex_V_user_attachment)) {
                $files = [];
                if ($request->hasfile('annex_V_user_attachment')) {
                    foreach ($request->file('annex_V_user_attachment') as $file) {
                        // $name = $request->name . 'annex_V_user_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'annex_V_user_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }
                }
                $content->annex_V_user_attachment = json_encode($files);
            }


            // ----------- Annexure V-User Requirements Specification end--------------------------


            // ----------- Annexure VI-Functional Requirement Specification start--------------------------

            if (!empty($request->annex_VI_req_attachment)) {
                $files = [];
                if ($request->hasfile('annex_VI_req_attachment')) {
                    foreach ($request->file('annex_VI_req_attachment') as $file) {
                        // $name = $request->name . 'annex_VI_req_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'annex_VI_req_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }
                }
                $content->annex_VI_req_attachment = json_encode($files);
            }

                // ----------- Annexure VI-Functional Requirement Specification end--------------------------

                // ----------- Annexure VII-Functional Specification start--------------------------

                if (!empty($request->annex_VII_fun_attachment)) {
                    $files = [];
                    if ($request->hasfile('annex_VII_fun_attachment')) {
                        foreach ($request->file('annex_VII_fun_attachment') as $file) {
                            // $name = $request->name . 'annex_VII_fun_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                            $name = $request->name . 'annex_VII_fun_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $file->move('upload/', $name);
                            $files[] = $name;
                        }
                    }
                    $content->annex_VII_fun_attachment = json_encode($files);
                }

                // ----------- Annexure VII-Functional Specification end--------------------------

                // ----------- Annexure VIII-Technical Specification start--------------------------

                if (!empty($request->annex_VIII_tech_attachment)) {
                $files = [];
                if ($request->hasfile('annex_VIII_tech_attachment')) {
                    foreach ($request->file('annex_VIII_tech_attachment') as $file) {
                        // $name = $request->name . 'annex_VIII_tech_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                        $name = $request->name . 'annex_VIII_tech_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move('upload/', $name);
                        $files[] = $name;
                    }
                }
                $content->annex_VIII_tech_attachment = json_encode($files);
                }

        // ----------- Annexure VIII-Technical Specification end--------------------------

        // ----------- Annexure IX Functional Risk Assssment start--------------------------

        if (!empty($request->annex_IX_risk_attachment)) {
        $files = [];
        if ($request->hasfile('annex_IX_risk_attachment')) {
            foreach ($request->file('annex_IX_risk_attachment') as $file) {
                // $name = $request->name . 'annex_IX_risk_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                $name = $request->name . 'annex_IX_risk_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move('upload/', $name);
                $files[] = $name;
            }
        }
        $content->annex_IX_risk_attachment = json_encode($files);
        }

        // ----------- Annexure IX Functional Risk Assssment end--------------------------

        // ----------- Annexure X-Design Specification start--------------------------

        if (!empty($request->annex_X_design_attachment)) {
        $files = [];
        if ($request->hasfile('annex_X_design_attachment')) {
            foreach ($request->file('annex_X_design_attachment') as $file) {
                // $name = $request->name . 'annex_X_design_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                $name = $request->name . 'annex_X_design_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move('upload/', $name);
                $files[] = $name;
            }
        }
        $content->annex_X_design_attachment = json_encode($files);
        }

        // ----------- Annexure X-Design Specification end--------------------------

            // ----------- Annexure XI Configuration Specification start--------------------------

        if (!empty($request->annex_XI_confi_attachment)) {
            $files = [];
            if ($request->hasfile('annex_XI_confi_attachment')) {
                foreach ($request->file('annex_XI_confi_attachment') as $file) {
                    // $name = $request->name . 'annex_XI_confi_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'annex_XI_confi_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }
            $content->annex_XI_confi_attachment = json_encode($files);
        }


        // ----------- Annexure XI Configuration Specification end--------------------------


       // ----------- Annexure XII Installation Infrastructure Operational Performance Qualification Protocol start--------------------------

       if (!empty($request->annex_XII_qua_proto_attachment)) {
        $files = [];
        if ($request->hasfile('annex_XII_qua_proto_attachment')) {
            foreach ($request->file('annex_XII_qua_proto_attachment') as $file) {
                // $name = $request->name . 'annex_XII_qua_proto_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                $name = $request->name . 'annex_XII_qua_proto_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move('upload/', $name);
                $files[] = $name;
            }
        }
        $content->annex_XII_qua_proto_attachment = json_encode($files);
        }

            // ----------- Annexure XII Installation Infrastructure Operational Performance Qualification Protocol end--------------------------

            // ----------- Annexure XIII Unit Integration Test Script start--------------------------

        if (!empty($request->annex_XIII_unit_integ_attachment)) {
            $files = [];
            if ($request->hasfile('annex_XIII_unit_integ_attachment')) {
                foreach ($request->file('annex_XIII_unit_integ_attachment') as $file) {
                    // $name = $request->name . 'annex_XIII_unit_integ_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'annex_XIII_unit_integ_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }
            $content->annex_XIII_unit_integ_attachment = json_encode($files);
        }

        // ----------- Annexure XIII Unit Integration Test Script end--------------------------

        // ----------- Annexure XIV Data Migration Protocol start--------------------------

        if (!empty($request->annex_XIV_data_migra_attachment)) {
        $files = [];
        if ($request->hasfile('annex_XIV_data_migra_attachment')) {
            foreach ($request->file('annex_XIV_data_migra_attachment') as $file) {
                // $name = $request->name . 'annex_XIV_data_migra_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $name = $request->name . 'annex_XIV_data_migra_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move('upload/', $name);
                $files[] = $name;
            }
        }
        $content->annex_XIV_data_migra_attachment = json_encode($files);
        }

        // ----------- Annexure XIV Data Migration Protocol end--------------------------

        // ----------- Annexure XV Data Qualification Protocol start--------------------------

        if (!empty($request->annex_XV_data_qualif_attachment)) {
        $files = [];
        if ($request->hasfile('annex_XV_data_qualif_attachment')) {
            foreach ($request->file('annex_XV_data_qualif_attachment') as $file) {
                // $name = $request->name . 'annex_XV_data_qualif_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $name = $request->name . 'annex_XV_data_qualif_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move('upload/', $name);
                $files[] = $name;
            }
        }
        $content->annex_XV_data_qualif_attachment = json_encode($files);
        }

        // ----------- Annexure XV Data Qualification Protocol end--------------------------



        //rajendra attachment
        if (!empty($request->htspattachement)) {
            $files = [];
            if ($request->hasfile('htspattachement')) {
                foreach ($request->file('htspattachement') as $file) {

                    // $name = $request->name . 'htspattachement' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'htspattachement' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->htspattachement = json_encode($files);
        }

        if (!empty($request->pvpattachement)) {
            $files = [];
            if ($request->hasfile('pvpattachement')) {
                foreach ($request->file('pvpattachement') as $file) {

                    // $name = $request->name . 'pvpattachement' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'pvpattachement' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->pvpattachement = json_encode($files);
        }

        if (!empty($request->AIQPattachement)) {
            $files = [];
            if ($request->hasfile('AIQPattachement')) {
                foreach ($request->file('AIQPattachement') as $file) {

                    // $name = $request->name . 'AIQPattachement' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'AIQPattachement' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->AIQPattachement = json_encode($files);
        }

        if (!empty($request->AOQPattachement)) {
            $files = [];
            if ($request->hasfile('AOQPattachement')) {
                foreach ($request->file('AOQPattachement') as $file) {

                    // $name = $request->name . 'AOQPattachement' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'AOQPattachement' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->AOQPattachement = json_encode($files);
        }

        if (!empty($request->APQPattachement)) {
            $files = [];
            if ($request->hasfile('APQPattachement')) {
                foreach ($request->file('APQPattachement') as $file) {

                    // $name = $request->name . 'APQPattachement' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'APQPattachement' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->APQPattachement = json_encode($files);
        }

        if (!empty($request->afqpattachement)) {
            $files = [];
            if ($request->hasfile('afqpattachement')) {
                foreach ($request->file('afqpattachement') as $file) {

                    // $name = $request->name . 'afqpattachement' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'afqpattachement' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->afqpattachement = json_encode($files);
        }
        if (!empty($request->afqrattachement)) {
            $files = [];
            if ($request->hasfile('afqrattachement')) {
                foreach ($request->file('afqrattachement') as $file) {

                    // $name = $request->name . 'afqrattachement' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'afqrattachement' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->afqrattachement = json_encode($files);
        }



        if (!empty($request->afursattachement)) {
            $files = [];
            if ($request->hasfile('afursattachement')) {
                foreach ($request->file('afursattachement') as $file) {

                    // $name = $request->name . 'afursattachement' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'afursattachement' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->afursattachement = json_encode($files);
        }


        if (!empty($request->aqpattachement)) {
            $files = [];
            if ($request->hasfile('aqpattachement')) {
                foreach ($request->file('aqpattachement') as $file) {

                    // $name = $request->name . 'aqpattachement' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'aqpattachement' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->aqpattachement = json_encode($files);
        }


        if (!empty($request->aqrattachement)) {
            $files = [];
            if ($request->hasfile('aqrattachement')) {
                foreach ($request->file('aqrattachement') as $file) {

                    // $name = $request->name . 'aqrattachement' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'aqrattachement' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->aqrattachement = json_encode($files);
        }


        if (!empty($request->pfmfattachement)) {
            $files = [];
            if ($request->hasfile('pfmfattachement')) {
                foreach ($request->file('pfmfattachement') as $file) {

                    // $name = $request->name . 'pfmfattachement' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'pfmfattachement' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->pfmfattachement = json_encode($files);
        }


        if (!empty($request->rfmfattachement)) {
            $files = [];
            if ($request->hasfile('rfmfattachement')) {
                foreach ($request->file('rfmfattachement') as $file) {

                    // $name = $request->name . 'rfmfattachement' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'rfmfattachement' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->rfmfattachement = json_encode($files);
        }

        if (!empty($request->annex_XVI_per_qualif_attachment)) {
            $files = [];
            if ($request->hasfile('annex_XVI_per_qualif_attachment')) {
                foreach ($request->file('annex_XVI_per_qualif_attachment') as $file) {

                    // $name = $request->name . 'annex_XVI_per_qualif_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'annex_XVI_per_qualif_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->annex_XVI_per_qualif_attachment = json_encode($files);
        }

        if (!empty($request->annex_XVII_valid_summ_attachment)) {
            $files = [];
            if ($request->hasfile('annex_XVII_valid_summ_attachment')) {
                foreach ($request->file('annex_XVII_valid_summ_attachment') as $file) {

                    // $name = $request->name . 'annex_XVII_valid_summ_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'annex_XVII_valid_summ_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->annex_XVII_valid_summ_attachment = json_encode($files);
        }

        if (!empty($request->annex_XVIII_trac_matri_attachment)) {
            $files = [];
            if ($request->hasfile('annex_XVIII_trac_matri_attachment')) {
                foreach ($request->file('annex_XVIII_trac_matri_attachment') as $file) {

                    // $name = $request->name . 'annex_XVIII_trac_matri_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'annex_XVIII_trac_matri_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->annex_XVIII_trac_matri_attachment = json_encode($files);
        }

        if (!empty($request->annex_XIX_syst_retir_attachment)) {
            $files = [];
            if ($request->hasfile('annex_XIX_syst_retir_attachment')) {
                foreach ($request->file('annex_XIX_syst_retir_attachment') as $file) {

                    // $name = $request->name . 'annex_XIX_syst_retir_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'annex_XIX_syst_retir_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $content->annex_XIX_syst_retir_attachment = json_encode($files);
        }


            if (!empty($request->purpose_pvr)) {
                $content->purpose_pvr = serialize($request->purpose_pvr);
            }
            if (!empty($request->scope_pvr)) {
                $content->scope_pvr = serialize($request->scope_pvr);
            }
            if (!empty($request->batchdetail_pvr)) {
                $content->batchdetail_pvr = serialize($request->batchdetail_pvr);
            }

            if (!empty($request->refrence_document_pvr)) {
                $content->refrence_document_pvr = serialize($request->refrence_document_pvr);
            }
            if (!empty($request->active_raw_material_pvr)) {
                $content->active_raw_material_pvr = serialize($request->active_raw_material_pvr);
            }
            if (!empty($request->primary_packingmaterial_pvr)) {
                $content->primary_packingmaterial_pvr = serialize($request->primary_packingmaterial_pvr);
            }
            if (!empty($request->used_equipment_calibration_pvr)) {
                $content->used_equipment_calibration_pvr = serialize($request->used_equipment_calibration_pvr);
            }
            if (!empty($request->result_of_intermediate_pvr)) {
                $content->result_of_intermediate_pvr = serialize($request->result_of_intermediate_pvr);
            }
            if (!empty($request->result_of_finished_product_pvr)) {
                $content->result_of_finished_product_pvr = serialize($request->result_of_finished_product_pvr);
            }

            if (!empty($request->result_of_packing_finished_pvr)) {
                $content->result_of_packing_finished_pvr = serialize($request->result_of_packing_finished_pvr);
            }
            if (!empty($request->criticalprocess_parameter_pvr)) {
                $content->criticalprocess_parameter_pvr = serialize($request->criticalprocess_parameter_pvr);
            }
            if (!empty($request->yield_at_various_stage_pvr)) {
                $content->yield_at_various_stage_pvr = serialize($request->yield_at_various_stage_pvr);
            }
            if (!empty($request->hold_time_study_pvr)) {
                $content->hold_time_study_pvr = serialize($request->hold_time_study_pvr);
            }
            if (!empty($request->cleaningvalidation_pvr)) {
                $content->cleaningvalidation_pvr = serialize($request->cleaningvalidation_pvr);
            }
            if (!empty($request->stability_study_pvr)) {
                $content->stability_study_pvr = serialize($request->stability_study_pvr);
            }
            if (!empty($request->deviation_if_any_pvr)) {
                $content->deviation_if_any_pvr = serialize($request->deviation_if_any_pvr);
            }
            if (!empty($request->changecontrol_pvr)) {
                $content->changecontrol_pvr = serialize($request->changecontrol_pvr);
            }

           if (!empty($request->summary_pvr)) {
                $content->summary_pvr = serialize($request->summary_pvr);
            }
            if (!empty($request->conclusion_pvr)) {
                $content->conclusion_pvr = serialize($request->conclusion_pvr);
            }
            if (!empty($request->proposed_parameter_upcoming_batch_pvr)) {
                $content->proposed_parameter_upcoming_batch_pvr = serialize($request->proposed_parameter_upcoming_batch_pvr);
            }
            if (!empty($request->report_approval_pvr)) {
                $content->report_approval_pvr = serialize($request->report_approval_pvr);
            }

        //-----------------------END Process Validation Report---------------------------------------



        //-----------------------Cleaning Validation protocol-doc ---------------------------------------



                if (!empty($request->objective_cvpd)) {
                    $content->objective_cvpd = serialize($request->objective_cvpd);
                }
                if (!empty($request->scope_cvpd)) {
                    $content->scope_cvpd = serialize($request->scope_cvpd);
                }
                if (!empty($request->purpose_cvpd)) {
                    $content->purpose_cvpd = serialize($request->purpose_cvpd);
                }

                if (!empty($request->responsibilities_cvpd)) {
                    $content->responsibilities_cvpd = serialize($request->responsibilities_cvpd);
                }
                if (!empty($request->identification_sensitive_product_contamination_cvpd)) {
                    $content->identification_sensitive_product_contamination_cvpd = serialize($request->identification_sensitive_product_contamination_cvpd);
                }
                if (!empty($request->matrix_worstcase_approach_cvpd)) {
                    $content->matrix_worstcase_approach_cvpd = serialize($request->matrix_worstcase_approach_cvpd);
                }
                if (!empty($request->acceptance_criteria_cvpd)) {
                    $content->acceptance_criteria_cvpd = serialize($request->acceptance_criteria_cvpd);
                }
                if (!empty($request->list_equipment_internal_surface_cvpd)) {
                    $content->list_equipment_internal_surface_cvpd = serialize($request->list_equipment_internal_surface_cvpd);
                }
                if (!empty($request->identification_clean_surfaces_cvpd)) {
                    $content->identification_clean_surfaces_cvpd = serialize($request->identification_clean_surfaces_cvpd);
                }

                if (!empty($request->sampling_method_cvpd)) {
                    $content->sampling_method_cvpd = serialize($request->sampling_method_cvpd);
                }
                if (!empty($request->recovery_studies_cvpd)) {
                    $content->recovery_studies_cvpd = serialize($request->recovery_studies_cvpd);
                }
                if (!empty($request->calculating_carry_over_cvpd)) {
                    $content->calculating_carry_over_cvpd = serialize($request->calculating_carry_over_cvpd);
                }
                if (!empty($request->calculating_rinse_analysis_cvpd)) {
                    $content->calculating_rinse_analysis_cvpd = serialize($request->calculating_rinse_analysis_cvpd);
                }
                if (!empty($request->general_procedure_clean_cvpd)) {
                    $content->general_procedure_clean_cvpd = serialize($request->general_procedure_clean_cvpd);
                }
                if (!empty($request->analytical_method_validation_cvpd)) {
                    $content->analytical_method_validation_cvpd = serialize($request->analytical_method_validation_cvpd);
                }
                if (!empty($request->list_cleaning_sop_cvpd)) {
                    $content->list_cleaning_sop_cvpd = serialize($request->list_cleaning_sop_cvpd);
                }
                if (!empty($request->clean_validation_exercise_cvpd)) {
                    $content->clean_validation_exercise_cvpd = serialize($request->clean_validation_exercise_cvpd);
                }

                if (!empty($request->evaluation_analytical_result_cvpd)) {
                    $content->evaluation_analytical_result_cvpd = serialize($request->evaluation_analytical_result_cvpd);
                }
                if (!empty($request->summary_conclusion_cvpd)) {
                    $content->summary_conclusion_cvpd = serialize($request->summary_conclusion_cvpd);
                }
                if (!empty($request->training_cvpd)) {
                    $content->training_cvpd = serialize($request->training_cvpd);
                }


             // cleaning validation report-doc

             if (!empty($request->objective_cvrd)) {
                $content->objective_cvrd = serialize($request->objective_cvrd);
            }
            if (!empty($request->scope_cvrd)) {
                $content->scope_cvrd = serialize($request->scope_cvrd);
            }
            if (!empty($request->purpose_cvrd)) {
                $content->purpose_cvrd = serialize($request->purpose_cvrd);
            }

            if (!empty($request->responsibilities_cvrd)) {
                $content->responsibilities_cvrd = serialize($request->responsibilities_cvrd);
            }
            if (!empty($request->analysis_methodology_cvrd)) {
                $content->analysis_methodology_cvrd = serialize($request->analysis_methodology_cvrd);
            }
            if (!empty($request->recovery_study_report_cvrd)) {
                $content->recovery_study_report_cvrd = serialize($request->recovery_study_report_cvrd);
            }
            if (!empty($request->acceptance_critria_cvrd)) {
                $content->acceptance_critria_cvrd = serialize($request->acceptance_critria_cvrd);
            }
            if (!empty($request->analytical_report_cvrd)) {
                $content->analytical_report_cvrd = serialize($request->analytical_report_cvrd);
            }
            if (!empty($request->physical_procedure_conformance_check_cvrd)) {
                $content->physical_procedure_conformance_check_cvrd = serialize($request->physical_procedure_conformance_check_cvrd);
            }
            if (!empty($request->conclusion_cvrd)) {
                $content->conclusion_cvrd = serialize($request->conclusion_cvrd);
            }


        //-----------------------END Cleaning validation protocol doc---------------------------------------

            // if ($request->hasfile('references')) {

            if (!empty($request->ann)) {
                $content->ann = serialize($request->ann);
            }
            if (!empty($request->annexuredata)) {
                $content->annexuredata = serialize($request->annexuredata);
            }
            if (!empty($request->distribution)) {
                $content->distribution = serialize($request->distribution);
            }

            // Process Validation Protocol
            if (!empty($request->responsibilityprvp)) {
                $content->responsibilityprvp = serialize($request->responsibilityprvp);
            }

            if (!empty($request->prvp_rawmaterial)) {
                $content->prvp_rawmaterial = serialize($request->prvp_rawmaterial);
            }

            if (!empty($request->pripackmaterial)) {
                $content->pripackmaterial = serialize($request->pripackmaterial);
            }

            if (!empty($request->equipCaliQuali)) {
                $content->equipCaliQuali = serialize($request->equipCaliQuali);
            }

            if (!empty($request->rationale_critical)) {
                $content->rationale_critical = serialize($request->rationale_critical);
            }

            if (!empty($request->general_instrument)) {
                $content->general_instrument = serialize($request->general_instrument);
            }

            if (!empty($request->process_flow)) {
                $content->process_flow = serialize($request->process_flow);
            }

            if (!empty($request->diagrammatic)) {
                $content->diagrammatic = serialize($request->diagrammatic);
            }

            if (!empty($request->critical_process)) {
                $content->critical_process = serialize($request->critical_process);
            }

            if (!empty($request->product_acceptance)) {
                $content->product_acceptance = serialize($request->product_acceptance);
            }

            if (!empty($request->holdtime_study)) {
                $content->holdtime_study = serialize($request->holdtime_study);
            }

            if (!empty($request->cleaning_validation)) {
                $content->cleaning_validation = serialize($request->cleaning_validation);
            }

            if (!empty($request->stability_study)) {
                $content->stability_study = serialize($request->stability_study);
            }

            if (!empty($request->deviation)) {
                $content->deviation = serialize($request->deviation);
            }
            if (!empty($request->change_control)) {
                $content->change_control = serialize($request->change_control);
            }
            if (!empty($request->summary_prvp)) {
                $content->summary_prvp = serialize($request->summary_prvp);
            }
            if (!empty($request->conclusion_prvp)) {
                $content->conclusion_prvp = serialize($request->conclusion_prvp);
            }
            if (!empty($request->training_prvp)) {
                $content->training_prvp = serialize($request->training_prvp);
            }


            // htps
            if (!empty($request->htsp_responsibility)) {
                $content->htsp_responsibility = serialize($request->htsp_responsibility);
            }
            if (!empty($request->htsp_description_of_sop)) {
                $content->htsp_description_of_sop = serialize($request->htsp_description_of_sop);
            }

            if (!empty($request->htsp_specifications)) {
                $content->htsp_specifications = serialize($request->htsp_specifications);
            }

            if (!empty($request->htsp_sampling_analysis)) {
                $content->htsp_sampling_analysis = serialize($request->htsp_sampling_analysis);
            }

            if (!empty($request->htsp_environmental_conditions)) {
                $content->htsp_environmental_conditions = serialize($request->htsp_environmental_conditions);
            }

            if (!empty($request->htsp_sample_quantity_calculation)) {
                $content->htsp_sample_quantity_calculation = serialize($request->htsp_sample_quantity_calculation);
            }
            if (!empty($request->htsp_deviation)) {
                $content->htsp_deviation = serialize($request->htsp_deviation);
            }
            if (!empty($request->htsp_summary)) {
                $content->htsp_summary = serialize($request->htsp_summary);
            }
            if (!empty($request->htsp_conclusion)) {
                $content->htsp_conclusion = serialize($request->htsp_conclusion);
            }


            // pvp

            if (!empty($request->reasonfor_validationpvp)) {
                $content->reasonfor_validationpvp = serialize($request->reasonfor_validationpvp);
            }
            if (!empty($request->pvp_responsibility)) {
                $content->pvp_responsibility = serialize($request->pvp_responsibility);
            }

            if (!empty($request->pvp_validationpvp)) {
                $content->pvp_validationpvp = serialize($request->pvp_validationpvp);
            }

            if (!empty($request->descriptionsop_pvp)) {
                $content->descriptionsop_pvp = serialize($request->descriptionsop_pvp);
            }

            if (!empty($request->packingmaterial_pvp)) {
                $content->packingmaterial_pvp = serialize($request->packingmaterial_pvp);
            }

            if (!empty($request->equipment_pvp)) {
                $content->equipment_pvp = serialize($request->equipment_pvp);
            }
            if (!empty($request->rationale_pvp)) {
                $content->rationale_pvp = serialize($request->rationale_pvp);
            }
            if (!empty($request->sampling_pvp)) {
                $content->sampling_pvp = serialize($request->sampling_pvp);
            }
            if (!empty($request->critical_pvp)) {
                $content->critical_pvp = serialize($request->critical_pvp);
            }
            if (!empty($request->product_acceptancepvp)) {
                $content->product_acceptancepvp = serialize($request->product_acceptancepvp);
            }
            if (!empty($request->Holdtime_pvp)) {
                $content->Holdtime_pvp = serialize($request->Holdtime_pvp);
            }

            if (!empty($request->cleaning_validationpvp)) {
                $content->cleaning_validationpvp = serialize($request->cleaning_validationpvp);
            }

            if (!empty($request->Stability_studypvp)) {
                $content->Stability_studypvp = serialize($request->Stability_studypvp);
            }

            if (!empty($request->Deviation_pvp)) {
                $content->Deviation_pvp = serialize($request->Deviation_pvp);
            }

            if (!empty($request->Change_controlpvp)) {
                $content->Change_controlpvp = serialize($request->Change_controlpvp);
            }
            if (!empty($request->Summary_pvp)) {
                $content->Summary_pvp = serialize($request->Summary_pvp);
            }
            if (!empty($request->Conclusion_pvp)) {
                $content->Conclusion_pvp = serialize($request->Conclusion_pvp);
            }






            $content->save();


            $griddata = $document->id;
            // Store data for Specification grid
            $SpecificationData = DocumentGrid::where(['document_type_id' => $griddata, 'identifier' => 'SPECIFICATION'])->firstOrNew();
            $SpecificationData->document_type_id = $griddata;
            $SpecificationData->identifier = 'SPECIFICATION';
            $SpecificationData->data = $request->specification_details;
            $SpecificationData->save();

         // specification   validation  grid
            $Specification_Validation_Data = DocumentGrid::where(['document_type_id' => $griddata, 'identifier' => 'SPECIFICATION_VALIDATION'])->firstOrNew();
            $Specification_Validation_Data->document_type_id = $griddata;
            $Specification_Validation_Data->identifier = 'SPECIFICATION_VALIDATION';
            $Specification_Validation_Data->data = $request->specification_validation_details;
            $Specification_Validation_Data->save();

            $specification_id = $document->id;
            //master finished product specification grid
            $specifications = specifications::where(['specification_id' => $specification_id, 'identifier' => 'specifications'])->firstOrNew();
            $specifications->specification_id = $specification_id;
            $specifications->identifier = 'specifications';
            $specifications->data = json_encode($request->specifications);
            $specifications->save();

            //master finished product standard testing procedure grid

            $specifications = specifications::where(['specification_id' => $specification_id, 'identifier' => 'specifications_testing'])->firstOrNew();
            $specifications->specification_id = $specification_id;
            $specifications->identifier = 'specifications_testing';
            $specifications->data = json_encode($request->specifications_testing);
            $specifications->save();

            // row matrial specification validation  grid
            $RowSpecification_Data = DocumentGrid::where(['document_type_id' => $griddata, 'identifier' => 'Row_Materail'])->firstOrNew();
            $RowSpecification_Data->document_type_id = $griddata;
            $RowSpecification_Data->identifier = 'Row_Materail';
            $RowSpecification_Data->data = $request->Row_Materail;
            $RowSpecification_Data->save();


            $DocumentGridData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'Rowmaterialtest'])->firstOrNew();
            $DocumentGridData->document_type_id = $document->id;
            $DocumentGridData->identifier = 'Rowmaterialtest';
            $DocumentGridData->data = $request->test;
            $DocumentGridData->save();

            $CalibrationQualificationstatus = DocumentGrid::where(['document_type_id' => $document->id, 'identifier' => 'CalibrationQualificationStatus'])->firstOrNew();
            $CalibrationQualificationstatus->document_type_id = $document->id;
            $CalibrationQualificationstatus->identifier = 'CalibrationQualificationStatus';
            $CalibrationQualificationstatus->data = $request->qualitycontrol_1;
            $CalibrationQualificationstatus->save();




            $PackingGridData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'Packingmaterialdata'])->firstOrNew();
            $PackingGridData->document_type_id = $document->id;
            $PackingGridData->identifier = 'Packingmaterialdata';
            $PackingGridData->data = $request->packingtest;
            // dd($PackingGridData);
            $PackingGridData->save();

            $GtpGridData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'gtp'])->firstOrNew();
            $GtpGridData->document_type_id = $document->id;
            $GtpGridData->identifier = 'gtp';
            $GtpGridData->data = $request->gtp;
            $GtpGridData->save();

            $RevisionData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_history'])->firstOrNew();
            $RevisionData->document_type_id = $document->id;
            $RevisionData->identifier = 'revision_history';
            $RevisionData->data = $request->revision_history;
            $RevisionData->save();

            $RevisionGridData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_data'])->firstOrNew();
            $RevisionGridData->document_type_id = $document->id;
            $RevisionGridData->identifier = 'revision_data';
            $RevisionGridData->data = $request->revision_data;
            $RevisionGridData->save();

            $RevisionGridInpsData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_inps_data'])->firstOrNew();
            $RevisionGridInpsData->document_type_id = $document->id;
            $RevisionGridInpsData->identifier = 'revision_inps_data';
            $RevisionGridInpsData->data = $request->revision_inps_data;
            $RevisionGridInpsData->save();

            $RevisionGridCvsData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_cvs_data'])->firstOrNew();
            $RevisionGridCvsData->document_type_id = $document->id;
            $RevisionGridCvsData->identifier = 'revision_cvs_data';
            $RevisionGridCvsData->data = $request->revision_cvs_data;
            $RevisionGridCvsData->save();

            $RevisionGridfpstpData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_fpstp_data'])->firstOrNew();
            $RevisionGridfpstpData->document_type_id = $document->id;
            $RevisionGridfpstpData->identifier = 'revision_fpstp_data';
            $RevisionGridfpstpData->data = $request->revision_fpstp_data;
            $RevisionGridfpstpData->save();

            $RevisionGridinpstpData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_inpstp_data'])->firstOrNew();
            $RevisionGridinpstpData->document_type_id = $document->id;
            $RevisionGridinpstpData->identifier = 'revision_inpstp_data';
            $RevisionGridinpstpData->data = $request->revision_inpstp_data;
            $RevisionGridinpstpData->save();


            $RevisionGridcvstpData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_cvstp_data'])->firstOrNew();
            $RevisionGridcvstpData->document_type_id = $document->id;
            $RevisionGridcvstpData->identifier = 'revision_cvstp_data';
            $RevisionGridcvstpData->data = $request->revision_cvstp_data;
            $RevisionGridcvstpData->save();

            $RevisionGridrawmsData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_rawms_data'])->firstOrNew();
            $RevisionGridrawmsData->document_type_id = $document->id;
            $RevisionGridrawmsData->identifier = 'revision_rawms_data';
            $RevisionGridrawmsData->data = $request->revision_rawms_data;
            $RevisionGridrawmsData->save();

            $RevisionGridrawmstpData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_rawmstp_data'])->firstOrNew();
            $RevisionGridrawmstpData->document_type_id = $document->id;
            $RevisionGridrawmstpData->identifier = 'revision_rawmstp_data';
            $RevisionGridrawmstpData->data = $request->revision_rawmstp_data;
            $RevisionGridrawmstpData->save();

            $RevisionGridpamsData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_pams_data'])->firstOrNew();
            $RevisionGridpamsData->document_type_id = $document->id;
            $RevisionGridpamsData->identifier = 'revision_pams_data';
            $RevisionGridpamsData->data = $request->revision_pams_data;
            $RevisionGridpamsData->save();

            $RevisionGridpiasData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_pias_data'])->firstOrNew();
            $RevisionGridpiasData->document_type_id = $document->id;
            $RevisionGridpiasData->identifier = 'revision_pias_data';
            $RevisionGridpiasData->data = $request->revision_pias_data;
            $RevisionGridpiasData->save();

            $RevisionGridmfpsData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_mfps_data'])->firstOrNew();
            $RevisionGridmfpsData->document_type_id = $document->id;
            $RevisionGridmfpsData->identifier = 'revision_mfps_data';
            $RevisionGridmfpsData->data = $request->revision_mfps_data;
            $RevisionGridmfpsData->save();

            $RevisionGridmfpstpData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_mfpstp_data'])->firstOrNew();
            $RevisionGridmfpstpData->document_type_id = $document->id;
            $RevisionGridmfpstpData->identifier = 'revision_mfpstp_data';
            $RevisionGridmfpstpData->data = $request->revision_mfpstp_data;
            $RevisionGridmfpstpData->save();
            
            $ProductSpecification = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'ProductSpecification'])->firstOrNew();
            $ProductSpecification->document_type_id = $document->id;
            $ProductSpecification->identifier = 'ProductSpecification';
            $ProductSpecification->data = $request->product;
            $ProductSpecification->save();




            $MaterialSpecification = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'MaterialSpecification'])->firstOrNew();
            $MaterialSpecification->document_type_id = $document->id;
            $MaterialSpecification->identifier = 'MaterialSpecification';
            $MaterialSpecification->data = $request->row_material;
            $MaterialSpecification->save();



            $Finished_Product = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'Finished_Product'])->firstOrNew();
            $Finished_Product->document_type_id = $document->id;
            $Finished_Product->identifier = 'Finished_Product';
            $Finished_Product->data = $request->finished_product;
            $Finished_Product->save();

            $Inprocess_standard = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'Inprocess_standard'])->firstOrNew();
            $Inprocess_standard->document_type_id = $document->id;
            $Inprocess_standard->identifier = 'Inprocess_standard';
            $Inprocess_standard->data = $request->inprocess_standard;
            $Inprocess_standard->save();

            $CLEANING_VALIDATION = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'CLEANING_VALIDATION'])->firstOrNew();
            $CLEANING_VALIDATION->document_type_id = $document->id;
            $CLEANING_VALIDATION->identifier = 'CLEANING_VALIDATION';
            $CLEANING_VALIDATION->data = $request->cleaning_validation;
            $CLEANING_VALIDATION->save();


            $SpecificationData_CVS = DocumentGrid::where(['document_type_id' => $document->id, 'identifier' => 'SpecificationCleaningValidationSpecification'])->firstOrNew();;
            $SpecificationData_CVS->document_type_id = $document->id;
            $SpecificationData_CVS->identifier = 'SpecificationCleaningValidationSpecification';
            $SpecificationData_CVS->data = $request->specification_details_cvs;
            $SpecificationData_CVS->save();

            $Specification_Validation_Data_CVS = DocumentGrid::where(['document_type_id' => $document->id, 'identifier' => 'SPECIFICATION_VALIDATION_CleaningValidationSpecification'])->firstOrNew();;
            $Specification_Validation_Data_CVS->document_type_id = $document->id;
            $Specification_Validation_Data_CVS->identifier = 'SPECIFICATION_VALIDATION_CleaningValidationSpecification';
            $Specification_Validation_Data_CVS->data = $request->specification_validation_details_cvs;
            $Specification_Validation_Data_CVS->save();



           $SpecificationData_invs = DocumentGrid::where(['document_type_id' => $document->id, 'identifier' => 'specificationInprocessValidationSpecification'])->firstOrNew();;
           $SpecificationData_invs->document_type_id = $document->id;
           $SpecificationData_invs->identifier = 'specificationInprocessValidationSpecification';
           $SpecificationData_invs->data = $request->specification_details_inps;
           $SpecificationData_invs->save();

           $Specification_Validation_Data_invs = DocumentGrid::where(['document_type_id' => $document->id, 'identifier' => 'SPECIFICATION_VALIDATION_Inprocess_Validation_Specification'])->firstOrNew();;
           $Specification_Validation_Data_invs->document_type_id = $document->id;
           $Specification_Validation_Data_invs->identifier = 'SPECIFICATION_VALIDATION_Inprocess_Validation_Specification';
           $Specification_Validation_Data_invs->data = $request->specification_validation_details_inps;
           $Specification_Validation_Data_invs->save();




           if (!empty($request->file_attach)) {
            $files = [];
            if ($request->hasfile('file_attach')) {
                foreach ($request->file('file_attach') as $file) {

                    // $name = $request->name . 'file_attach' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'file_attach' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $document->file_attach = json_encode($files);
        }



        if (!empty($request->attach_cvpd)) {
            $files = [];
            if ($request->hasfile('attach_cvpd')) {
                foreach ($request->file('attach_cvpd') as $file) {

                    // $name = $request->name . 'attach_cvpd' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'attach_cvpd' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $document->attach_cvpd = json_encode($files);
        }


        if (!empty($request->attachment_srt)) {
            $files = [];
            if ($request->hasfile('attachment_srt')) {
                foreach ($request->file('attachment_srt') as $file) {

                    // $name = $request->name . 'attachment_srt' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'attachment_srt' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $document->attachment_srt = json_encode($files);
        }

        if (!empty($request->attachment_spt)) {
            $files = [];
            if ($request->hasfile('attachment_spt')) {
                foreach ($request->file('attachment_spt') as $file) {

                    // $name = $request->name . 'attachment_spt' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'attachment_spt' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $document->attachment_spt = json_encode($files);
        }

        if (!empty($request->attachment_ehtsr)) {
            $files = [];
            if ($request->hasfile('attachment_ehtsr')) {
                foreach ($request->file('attachment_ehtsr') as $file) {

                    // $name = $request->name . 'attachment_ehtsr' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'attachment_ehtsr' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $document->attachment_ehtsr = json_encode($files);
        }

        if (!empty($request->attachment_ehtsprt)) {
            $files = [];
            if ($request->hasfile('attachment_ehtsprt')) {
                foreach ($request->file('attachment_ehtsprt') as $file) {

                    // $name = $request->name . 'attachment_ehtsprt' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'attachment_ehtsprt' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $document->attachment_ehtsprt = json_encode($files);
        }

        if (!empty($request->attach_comp_nitrogen)) {
            $files = [];
            if ($request->hasfile('attach_comp_nitrogen')) {
                foreach ($request->file('attach_comp_nitrogen') as $file) {

                    // $name = $request->name . 'attach_comp_nitrogen' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'attach_comp_nitrogen' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $document->attach_comp_nitrogen = json_encode($files);
        }


        if (!empty($request->file_attach_qm)) {
            $files = [];
            if ($request->hasfile('file_attach_qm')) {
                foreach ($request->file('file_attach_qm') as $file) {

                    // $name = $request->name . 'file_attach_qm' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'file_attach_qm' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $document->file_attach_qm = json_encode($files);
        }



        if (!empty($request->file_attach_vmp)) {
            $files = [];
            if ($request->hasfile('file_attach_vmp')) {
                foreach ($request->file('file_attach_vmp') as $file) {

                    // $name = $request->name . 'file_attach_vmp' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'file_attach_vmp' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $document->file_attach_vmp = json_encode($files);
        }



        if (!empty($request->procumrepo_file_attach)) {
            $files = [];
            if ($request->hasfile('procumrepo_file_attach')) {
                foreach ($request->file('procumrepo_file_attach') as $file) {

                    // $name = $request->name . 'procumrepo_file_attach' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'procumrepo_file_attach' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $document->procumrepo_file_attach = json_encode($files);
        }


        if (!empty($request->file_attach_pvr)) {
            $files = [];
            if ($request->hasfile('file_attach_pvr')) {
                foreach ($request->file('file_attach_pvr') as $file) {

                    // $name = $request->name . 'file_attach_pvr' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'file_attach_pvr' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $document->file_attach_pvr = json_encode($files);
        }

        if (!empty($request->file_attach_cvrd)) {
            $files = [];
            if ($request->hasfile('file_attach_cvrd')) {
                foreach ($request->file('file_attach_cvrd') as $file) {

                    // $name = $request->name . 'file_attach_cvrd' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $name = $request->name . 'file_attach_cvrd' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }

            }
            $document->file_attach_cvrd = json_encode($files);
        }

        $document->save();


            toastr()->success('Document created');

            return redirect()->route('documents.index');
        } else {
            toastr()->error('Not working');

            return redirect()->back();
        }
    }

    /**
     * Display the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function show(Document $document)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Document  $document
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        
        $users = User::all();
        if (!empty($users)) {
            foreach ($users as $data) {
                $data->role = RoleGroup::where('id', $data->role)->value('name');
            }
        }

        $document_data = Document::all();
        if (!empty($document_data)) {
            foreach ($document_data as $temp) {
                if (!empty($temp)) {
                    $temp->division = Division::where('id', $temp->division_id)->value('name');
                    $temp->typecode = DocumentType::where('id', $temp->document_type_id)->value('typecode');
                    $temp->year = Carbon::parse($temp->created_at)->format('Y');
                }
            }
        }
        /*
        |--------------------------------------------------------------------------
        | Distribution history - copy wise rows
        |--------------------------------------------------------------------------
        */

        $printHistory = PrintHistory::where('document_id', $id)->orderBy('created_at', 'asc')->get()->map(function ($row) {

            $row->history_type = 'print';
            $row->history_id = $row->id;

            return $row;
        });

        $downloadHistory = DownloadHistory::where('document_id', $id)->orderBy('created_at', 'asc')->get()->map(function ($row) {

            $row->history_type = 'download';
            $row->history_id = $row->id;

            return $row;
        });

        /*
        |--------------------------------------------------------------------------
        | Existing saved per-copy grid records
        |--------------------------------------------------------------------------
        */

        $savedDistributionRecords = DocumentGridData::where(
            'document_id', $id
        )->get()->keyBy(function ($row) {
            return $row->history_type . '_' . $row->history_id . '_' . (int) $row->copy_number;
        });

        /*
        |--------------------------------------------------------------------------
        | Print + download histories
        |--------------------------------------------------------------------------
        */

        $combinedHistories = $printHistory
            ->concat($downloadHistory)
            ->sortBy('created_at')
            ->values();

        $PH = collect();

        foreach ($combinedHistories as $history) {

            $issuedCopies = (int) (
                $history->total_issued_copies
                ?? $history->issued_copies
                ?? $history->document_printed_copies
                ?? $history->issue_copies
                ?? 0
            );

            if ($issuedCopies < 1) {
                continue;
            }

            for (
                $copyNumber = 1;
                $copyNumber <= $issuedCopies;
                $copyNumber++
            ) {

                /*
                |--------------------------------------------------------------------------
                | Clone history so every copy becomes an independent row
                |--------------------------------------------------------------------------
                */

                $copyRow = clone $history;

                $copyRow->copy_number = $copyNumber;

                $copyRow->formatted_copy_number = str_pad(
                    $copyNumber,
                    3,
                    '0',
                    STR_PAD_LEFT
                );

                /*
                |--------------------------------------------------------------------------
                | Since one row represents one physical copy
                |--------------------------------------------------------------------------
                */

                $copyRow->issued_copies = 1;

                /*
                |--------------------------------------------------------------------------
                | Request ID
                |--------------------------------------------------------------------------
                */

                $copyRow->request_id =
                    $history->request_id
                    ?? null;

                /*
                |--------------------------------------------------------------------------
                | Find saved retrieval/destruction record for this exact copy
                |--------------------------------------------------------------------------
                */

                $historyKey =
                    $history->history_type
                    . '_'
                    . $history->history_id
                    . '_'
                    . $copyNumber;

                $savedGrid =
                    $savedDistributionRecords->get(
                        $historyKey
                    );

                /*
                |--------------------------------------------------------------------------
                | Saved grid identity
                |--------------------------------------------------------------------------
                */

                $copyRow->distribution_grid_id =
                    $savedGrid->id ?? null;

                /*
                |--------------------------------------------------------------------------
                | Distribution values
                |--------------------------------------------------------------------------
                */

                $copyRow->document_title =
                    $savedGrid->document_title
                    ?? $history->document_title
                    ?? null;

                $copyRow->document_number =
                    $savedGrid->document_number
                    ?? $history->document_number
                    ?? null;

                $copyRow->document_printed_by =
                    $savedGrid->document_printed_by
                    ?? $history->issued_by
                    ?? $history->user_id
                    ?? null;

                $copyRow->issuance_date =
                    $savedGrid->issuance_date
                    ?? $history->issued_date
                    ?? $history->date
                    ?? null;

                $copyRow->issuance_to =
                    $savedGrid->issuance_to
                    ?? $history->issuance_to
                    ?? null;

                $copyRow->issued_reason =
                    $savedGrid->issued_reason
                    ?? $history->print_reason
                    ?? $history->issued_reason
                    ?? null;

                $copyRow->location =
                    $savedGrid->location
                    ?? $history->issued_to_department
                    ?? $history->department
                    ?? null;

                /*
                |--------------------------------------------------------------------------
                | Retrieval values
                |--------------------------------------------------------------------------
                */

                $copyRow->retrieval_status =
                    $savedGrid->retrieval_status
                    ?? null;

                $copyRow->retrieval_by =
                    $savedGrid->retrieval_by
                    ?? null;

                $copyRow->retrieval_date =
                    $savedGrid->retrieval_date
                    ?? null;

                $copyRow->retrieved_reason =
                    $savedGrid->retrieved_reason
                    ?? null;

                /*
                |--------------------------------------------------------------------------
                | Destruction values
                |--------------------------------------------------------------------------
                */

                $copyRow->destructed_by =
                    $savedGrid->destructed_by
                    ?? null;

                $copyRow->destruction_date =
                    $savedGrid->destruction_date
                    ?? null;

                $copyRow->destructed_copies =
                    $savedGrid->destructed_copies
                    ?? null;

                $copyRow->destruction_reason =
                    $savedGrid->destruction_reason
                    ?? null;

                $copyRow->remark = $savedGrid->remark ?? null;

                $PH->push($copyRow);
            }
        }

        $print_history = PrintHistory::join('users', 'print_histories.user_id', 'users.id')->select('print_histories.*', 'users.name as user_name')->where('document_id', $id)->get();
        $document = Document::join('users', 'documents.originator_id', 'users.id')->leftjoin('document_types', 'documents.document_type_id', 'document_types.id')
            ->join('divisions', 'documents.division_id', 'divisions.id')->leftjoin('departments', 'documents.department_id', 'departments.id')
            ->select('documents.*', 'users.name as originator_name', 'document_types.name as document_type_name', 'divisions.name as division_name', 'departments.name as dept_name')->where('documents.id', $id)->first();
        $document->date = Carbon::parse($document->created_at)->format('d-M-Y');
        $document['document_content'] = DocumentContent::where('document_id', $id)->first();
        $document_distribution_grid = DocumentGridData::where('document_id', $id)->get();
        $parentChildRecords = DB::table('action_items')->get();
        $specifications = specifications::where(['specification_id' => $document->id, 'identifier' => 'specifications'])->first();
        $specifications_testing = specifications::where(['specification_id' => $document->id, 'identifier' => 'specifications_testing'])->first();
        
        // Check if $specifications exists before accessing 'data'
        if ($specifications) {
            $specifications->data = json_decode($specifications->data, true);
        } else {
            $specifications = (object) ['data' => []]; // Empty object with default data
        }
        
        // Check if $specifications_testing exists before accessing 'data'
        if ($specifications_testing) {
            $specifications_testing->data = json_decode($specifications_testing->data, true);
        } else {
            $specifications_testing = (object) ['data' => []]; // Empty object with default data
        }
        

        $document['division'] = Division::where('id', $document->division_id)->value('name');
        $year = Carbon::parse($document->created_at)->format('Y');
        $trainer = User::get();
        $trainingDoc = DocumentTraining::where('document_id', $id)->first();
        $history = DocumentHistory::where('document_id', $id)->get();
        $documentsubTypes = DocumentSubtype::all();
    
        $keywords = Keyword::where('document_id', $id)->get();
        $annexure = Annexure::where('document_id', $id)->first();

        $signature = StageManage::where('document_id', $id)->get();
        $reviewer = User::get();
        // $reviewer = DB::table('user_roles')
        //     ->join('users', 'user_roles.user_id', '=', 'users.id')
        //     ->select('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name')
        //     ->where('user_roles.q_m_s_processes_id', 89)
        //     ->where('user_roles.q_m_s_roles_id', 2)
        //     ->groupBy('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name')
        //     ->get();
        $approvers = User::get();
        // $approvers = DB::table('user_roles')
        //     ->join('users', 'user_roles.user_id', '=', 'users.id')
        //     ->select('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name')
        //     ->where('user_roles.q_m_s_processes_id', 89)
        //     ->where('user_roles.q_m_s_roles_id', 1)
        //     ->groupBy('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name')
        //     ->get();
        $reviewergroup = Grouppermission::where('role_id', 2)->get();
        $approversgroup = Grouppermission::where('role_id', 1)->get();
        $user = User::all();
        $departments = Department::all();
        $documentTypes = DocumentType::all();
        $documentLanguages = DocumentLanguage::all();


        if ($document->revised == 'Yes') {
            $revisionNumber = str_pad($document->revised_doc, 2, '0', STR_PAD_LEFT);
        } else {
            $revisionNumber = '00';
        }

        // Filter documents by department_id and sop_type_short
        $departmentId = $document->department_id;
        $sopTypeShort = $document->sop_type_short;

        if (!$departmentId) {
            return redirect()->back()->withErrors(['error' => 'Department ID not associated with this document']);
        }

        $documents = Document::where('department_id', $departmentId)
            ->where('sop_type_short', $sopTypeShort)
            ->orderBy('id')
            ->get();

        $counter = 0;
        foreach ($documents as $doc) {
            $counter++;
            $doc->currentId = $counter;

            if ($doc->id == $id) {
                $currentId = $doc->currentId;
            }
        }

        $revisedDocuments = Document::where('revised', 'Yes')->get()->map(function ($document) {
            $revisionNumber = str_pad($document->revised_doc, 2, '0', STR_PAD_LEFT);
            $currentId = str_pad($document->id, 3, '0', STR_PAD_LEFT);
        
            if (in_array($document->sop_type_short, ['EOP', 'IOP'])) {
                $sopNumber = "{$document->department_id}/{$document->sop_type_short}/{$currentId}-{$revisionNumber}";
            } else {
                $sopNumber = "{$document->sop_type_short}/{$document->department_id}/{$currentId}-{$revisionNumber}";
            }
        
            return $sopNumber;
        });
        
        $revisedSopNumbers = $revisedDocuments->toArray();
        
        

        $hods = User::get();

        $GtpGridData = DocumentGrid::where('document_type_id', $id)->where('identifier', "gtp")->first();

        $RevisionHistoryData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_history")->first();
        $RevisionGridData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_data")->first();
        $RevisionGridInpsData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_inps_data")->first();
        $RevisionGridCvsData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_cvs_data")->first();
        $RevisionGridfpstpData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_fpstp_data")->first();
   
        $RevisionGridinpstpData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_inpstp_data")->first();
        $RevisionGridcvstpData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_cvstp_data")->first();
        $RevisionGridrawmsData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_rawms_data")->first();
        $RevisionGridrawmstpData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_rawmstp_data")->first();
        $RevisionGridpamsData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_pams_data")->first();
        $RevisionGridpiasData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_pias_data")->first();
        $RevisionGridmfpsData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_mfps_data")->first();
        $RevisionGridmfpstpData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_mfpstp_data")->first();


        $ProductSpecification = DocumentGrid::where('document_type_id', $id)->where('identifier', "ProductSpecification")->first();
        $MaterialSpecification = DocumentGrid::where('document_type_id', $id)->where('identifier', "MaterialSpecification")->first();

        $sampleReconcilation = TDSDocumentGrid::where('tds_id', $id)->where('identifier', "sampleReconcilation")->first();
        
        if ($sampleReconcilation && !empty($sampleReconcilation->data)) {
            $sampleReconcilation->data = json_decode($sampleReconcilation->data, true);
        }

        $summaryResult = TDSDocumentGrid::where('tds_id', $id)->where('identifier', "summaryResult")->first();

        if ($summaryResult && !empty($summaryResult->data)) {
        $summaryResult->data = json_decode($summaryResult->data, true);
        }

        // $hods = DB::table('user_roles')
        //     ->join('users', 'user_roles.user_id', '=', 'users.id')
        //     ->select('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the select statement
        //     ->where('user_roles.q_m_s_processes_id', 89)
        //     ->where('user_roles.q_m_s_roles_id', 4)
        //     ->groupBy('user_roles.q_m_s_processes_id', 'users.id', 'users.role', 'users.name') // Include all selected columns in the group by clause
        //     ->get();

        return view('frontend.documents.edit', compact(
            'document',
            'departments',
            'documentTypes',
            'documentLanguages',
            'reviewer',
            'approvers',
            'hods',
            'reviewergroup',
            'approversgroup',
            'year',
            'print_history',
            'signature',
            'trainer',
            'document_data',
            'users',
            'trainingDoc',
            'history',
            'keywords',
            'annexure',
            'documentsubTypes',
            'document_distribution_grid',
            'specifications',
            'specifications_testing',
            'summaryResult',
            'GtpGridData',
            'RevisionHistoryData',
            'currentId',
             'revisionNumber',
            'RevisionGridData',
             'RevisionGridInpsData',
             'RevisionGridCvsData',
             'RevisionGridfpstpData',
             'RevisionGridinpstpData',
             'RevisionGridcvstpData',
             'RevisionGridrawmsData',
             'RevisionGridrawmstpData',
             'RevisionGridpamsData',
             'RevisionGridpiasData',
             'RevisionGridmfpsData',
             'RevisionGridmfpstpData',
             'ProductSpecification',
             'MaterialSpecification',
             'revisedSopNumbers','PH','sampleReconcilation'

        ));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Models\Document  $document
     * @return \Illuminate\Http\Response
     */


    public function documentReviewComment($id, Request $request)
    {

        $document = Document::findOrFail($id);

        $currentUserId = auth()->id();

        // Decode existing comments or initialize an empty array
        $reviewerComments = $document->reviewer_comments ? json_decode($document->reviewer_comments, true) : [];
        $approverComments = $document->approver_comments ? json_decode($document->approver_comments, true) : [];

        // Update only the current user's comment
        if ($request->has("reviewer_comments.$currentUserId")) {
            $reviewerComments[$currentUserId] = $request->input("reviewer_comments.$currentUserId");
        }

        if ($request->has("approver_comments.$currentUserId")) {
            $approverComments[$currentUserId] = $request->input("approver_comments.$currentUserId");
        }

        // Save back the updated comments
        $document->reviewer_comments = json_encode($reviewerComments);
        $document->approver_comments = json_encode($approverComments);
        $document->save();

        return back()->with('success', 'Your comment has been saved successfully.');
    
    }

    public function update($id, Request $request)
    {

        if ($request->submit == 'save') {
            $lastDocument = Document::find($id);
            $lastContent = DocumentContent::firstOrNew([
                'document_id' => $id
            ]);
            $lastTraining = DocumentTraining::where('document_id', $id)->first();
            $document = Document::find($id);
        if ($document->status !== 'Effective') {
            if ($document->stage <= 7) {
                $document->document_name = $request->document_name;
                $document->short_description = $request->short_desc;
                $document->description = $request->description;

                $document->legacy_number = $request->legacy_number;
                $document->due_dateDoc = $request->due_dateDoc;

                /*
                |--------------------------------------------------------------------------
                | Old Numbering Values
                |--------------------------------------------------------------------------
                */

                $oldDepartmentId = $document->department_id;
                $oldDocumentTypeId = $document->document_type_id;
                $oldSopType = $document->sop_type;
                $oldSopTypeShort = $document->sop_type_short;

                $oldRevised = $document->revised ?? 'No';
                $oldRevisedDoc = $document->revised_doc;



                /*
                |--------------------------------------------------------------------------
                | New Numbering Values
                |--------------------------------------------------------------------------
                */

                $newDepartmentId = $request->department_id;
                $newDocumentTypeId = $request->document_type_id;
                $newSopType = $request->sop_type;
                $newSopTypeShort = $request->sop_type_short;

                $newRevised = $request->revised ?? $document->revised ?? 'No';
                $newRevisedDoc = $request->revised_doc ?? $document->revised_doc;

                $documentNumberFieldsChanged =
                (string) $oldDepartmentId !== (string) $newDepartmentId
                || (string) $oldDocumentTypeId !== (string) $newDocumentTypeId
                || (string) $oldSopType !== (string) $newSopType
                || $oldSopTypeShort !== $newSopTypeShort
                || (string) $oldRevised !== (string) $newRevised
                || (string) $oldRevisedDoc !== (string) $newRevisedDoc;

                $document->sop_type = $newSopType;
                $document->sop_type_short = $newSopTypeShort;
                $document->department_id = $newDepartmentId;
                $document->document_type_id = $newDocumentTypeId;
                $document->document_subtype_id = $request->document_subtype_id;

                $document->document_language_id = $request->document_language_id;

                if ($documentNumberFieldsChanged) {

                    $document->document_number = $this->generateDocumentNumber(
                        $newDepartmentId,
                        $newDocumentTypeId,
                        $newSopType,
                        $newSopTypeShort,
                        $newRevised,
                        $newRevisedDoc,
                        $document->id
                    );

                    $document->base_document_number =
                        $this->extractBaseDocumentNumber(
                            $document->document_number
                        );

                }

                //tds
                $document->product_material_name = $request->product_material_name;
                $document->tds_no = $request->tds_no;
                $document->Reference_Standard = $request->Reference_Standard;
                $document->batch_no = $request->batch_no;
                $document->ar_no = $request->ar_no;
                $document->mfg_date = $request->mfg_date;
                $document->exp_date = $request->exp_date;
                $document->analysis_start_date = $request->analysis_start_date;
                $document->analysis_completion_date = $request->analysis_completion_date;
                $document->specification_no = $request->specification_no;
                $document->tds_remark = $request->tds_remark;
                $document->name_of_material_sample = $request->name_of_material_sample;
                $document->sample_reconcilation_batchNo = $request->sample_reconcilation_batchNo;
                $document->sample_reconcilation_arNo = $request->sample_reconcilation_arNo;
                $document->sample_quatity_received = $request->sample_quatity_received;
                $document->total_quantity_consumed = $request->total_quantity_consumed;
                $document->balance_quantity = $request->balance_quantity;
                $document->balance_quantity_destructed = $request->balance_quantity_destructed;

                //mfps
                $document->specification_mfps_no = $request->specification_mfps_no;
                $document->stp_mfps_no = $request->stp_mfps_no;

                $document->mfproduct_name = $request->mfproduct_name;
                $document->master_specification = $request->master_specification;

                //mfpstp
                $document->stp_mfpstp_no = $request->stp_mfpstp_no;
                $document->specification_mfpstp_no = $request->specification_mfpstp_no;
                $document->mfpstp_specification = $request->mfpstp_specification;
                $document->product_name_mstp = $request->product_name_mstp;


                $document->packing_material_name = $request->packing_material_name;
                $document->item_code = $request->item_code;
                $document->name_pack_material = $request->name_pack_material;
                $document->standard_pack = $request->standard_pack;
                $document->sampling_plan = $request->sampling_plan;
                $document->sampling_instruction = $request->sampling_instruction;
                $document->sample_analysis = $request->sample_analysis;
                $document->control_sample = $request->control_sample;
                $document->safety_precaution = $request->safety_precaution;
                $document->storage_condition = $request->storage_condition;
                $document->approved_vendor = $request->approved_vendor;
                $document->packingmaterial_specification = $request->packingmaterial_specification; 
                $document->stp_no = $request->stp_no;

                //raw material specification
                $document->material_name = $request->material_name;
                  $document->refrence_rms = $request->refrence_rms;
                $document->cas_no_row_material = $request->cas_no_row_material;
                $document->molecular_formula_row_material = $request->molecular_formula_row_material;
                $document->molecular_weight_row_material = $request->molecular_weight_row_material;
                $document->storage_condition_row_material = $request->storage_condition_row_material;
                $document->retest_period_row_material = $request->retest_period_row_material;
                $document->sampling_procedure_row_material = $request->sampling_procedure_row_material;
                $document->item_code_row_material = $request->item_code_row_material;
                $document->sample_quantity_row_material = $request->sample_quantity_row_material;
                $document->reserve_sample_quantity_row_material = $request->reserve_sample_quantity_row_material;
                $document->retest_sample_quantity_row_material = $request->retest_sample_quantity_row_material;
                $document->sampling_instructions_row_material = $request->sampling_instructions_row_material;
                $document->rawmaterials_specifications = $request->rawmaterials_specifications;
                $document->IR_Test = $request->IR_Test;

                //raw material stp
                $document->product_name_rawmstp = $request->product_name_rawmstp;
                $document->rawmaterials_testing = $request->rawmaterials_testing;

                $document->fps_specificationGrid = $request->fps_specificationGrid;
                $document->cvs_specificationGrid = $request->cvs_specificationGrid;
                $document->ips_specificationGrid = $request->ips_specificationGrid;

                // PIAS
                $document->pia_name = $request->pia_name;
                $document->pia_name_code = $request->pia_name_code;
                // $document->select_specification = $request->select_specification;
                $document->select_specification = $request->input('select_specification');
         
                // Finished Product Specification
                $document->fsproduct_name = $request->fsproduct_name;
                $document->generic_name = $request->generic_name;
                $document->brand_name = $request->brand_name;
                $document->label_claim = $request->label_claim;
                $document->product_code = $request->product_code;
                $document->fsstorage_condition = $request->fsstorage_condition;
                $document->sample_quantity = $request->sample_quantity;
                $document->reserve_sample = $request->reserve_sample;
                $document->custom_sample = $request->custom_sample;
                $document->reference = $request->reference;
                $document->sampling_instructions = $request->sampling_instructions;


                //Cleaning Validation Specification
                $document->product_name_cvs = $request->product_name_cvs;
                $document->generic_name_cvs = $request->generic_name_cvs;
                $document->brand_name_cvs = $request->brand_name_cvs;
                $document->label_claim_cvs = $request->label_claim_cvs;
                $document->product_code_cvs = $request->product_code_cvs;
                $document->storage_condition_cvs = $request->storage_condition_cvs;
                $document->sample_quantity_cvs = $request->sample_quantity_cvs;
                $document->reserve_sample_cvs = $request->reserve_sample_cvs;
                $document->custom_sample_cvs = $request->custom_sample_cvs;
                $document->reference_cvs = $request->reference_cvs;
                $document->sampling_instructions_cvs = $request->sampling_instructions_cvs;

               //Inprocess Validation specification
                $document->product_name_inps = $request->product_name_inps;
                $document->generic_name_inps = $request->generic_name_inps;
                $document->brand_name_inps = $request->brand_name_inps;
                $document->label_claim_inps = $request->label_claim_inps;
                $document->product_code_inps = $request->product_code_inps;
                $document->storage_condition_inps = $request->storage_condition_inps;
                $document->sample_quantity_inps = $request->sample_quantity_inps;
                $document->reserve_sample_inps = $request->reserve_sample_inps;
                $document->custom_sample_inps = $request->custom_sample_inps;
                $document->reference_inps = $request->reference_inps;
                $document->sampling_instructions_inps = $request->sampling_instructions_inps;

                $document->training_required = $request->training_required;
                $document->attach_draft_doocument = $request->attach_draft_doocument;
                $document->notify_to = json_encode($request->notify_to);

                $document->master_copy_number = $request->master_copy_number;
                $document->controlled_copy_number = $request->controlled_copy_number;
                $document->display_copy_number = $request->display_copy_number;
                $document->master_user_department = $request->master_user_department;
                $document->controlled_user_department = $request->controlled_user_department;
                $document->display_user_department = $request->display_user_department;
                $document->tds_name_code = $request->tds_name_code;
                $document->total_no_pages = $request->total_no_pages;

                if ($request->keywords) {
                    $document->keywords = implode(',', $request->keywords);
                }

                if (is_array($request->notify_to)) {
                    $document->notify_to = implode(',', $request->notify_to);
                }

                if ($request->reference_record) {
                    $document->reference_record = implode(',', $request->reference_record);
                }


                if ($request->hasfile('attach_draft_doocument')) {

                    $image = $request->file('attach_draft_doocument');

                    $ext = $image->getClientOriginalExtension();

                    $image_name = date('y-m-d') . '-' . rand() . '.' . $ext;

                    $image->move('upload/document/', $image_name);

                    $document->attach_draft_doocument = $image_name;
                }

                if ($request->hasfile('attach_effective_docuement')) {

                    $image = $request->file('attach_effective_docuement');

                    $ext = $image->getClientOriginalExtension();

                    $image_name = date('y-m-d') . '-' . rand() . '.' . $ext;

                    $image->move('upload/document/', $image_name);

                    $document->attach_effective_docuement = $image_name;
                }
                $document->revision_summary = $request->revision_summary;
                $document->revision_type = $request->revision_type;
                $document->major = $request->major;
                // $document->minor = $request->minor;



                if (!empty($request->reviewers)) {
                    $document->reviewers = implode(',', $request->reviewers);
                }
                if (!empty($request->approvers)) {
                    $document->approvers = implode(',', $request->approvers);
                }
                if (!empty($request->hods)) {
                    $document->hods = implode(',', $request->hods);
                }
                if (!empty($request->reviewers_group)) {
                    $document->reviewers_group = implode(',', $request->reviewers_group);
                }
                if (!empty($request->approver_group)) {
                    $document->approver_group = implode(',', $request->approver_group);
                }
            }
        }    

            if (!empty($request->ForComANiGasProtocolfile_attach) || !empty($request->deleted_ForComANiGasProtocolfile_attach)) {
                $existingFiles = json_decode($document->ForComANiGasProtocolfile_attach, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_ForComANiGasProtocolfile_attach)) {
                    $filesToDelete = explode(',', $request->deleted_ForComANiGasProtocolfile_attach);
                    $existingFiles = array_filter($existingFiles, function ($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('ForComANiGasProtocolfile_attach')) {
                    foreach ($request->file('ForComANiGasProtocolfile_attach') as $file) {
                        $name = $request->name . 'ForComANiGasProtocolfile_attach' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->ForComANiGasProtocolfile_attach = json_encode($allFiles);
            }

            //          packing validation report atachment
            if (!empty($request->PacValRepfile_attach) || !empty($request->deleted_PacValRepfile_attach)) {
                $existingFiles = json_decode($document->PacValRepfile_attach, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_PacValRepfile_attach)) {
                    $filesToDelete = explode(',', $request->deleted_PacValRepfile_attach);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('PacValRepfile_attach')) {
                    foreach ($request->file('PacValRepfile_attach') as $file) {
                        $name = $request->name . 'PacValRepfile_attach' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->PacValRepfile_attach = json_encode($allFiles);
            }

            // HolTimSut file attachment handling
            if (!empty($request->HolTimSutRepfile_attach) || !empty($request->deleted_HolTimSutRepfile_attach)) {
            $existingFiles = json_decode($document->HolTimSutRepfile_attach, true) ?? [];

            // Handle deleted files
            if (!empty($request->deleted_HolTimSutRepfile_attach)) {
            $filesToDelete = explode(',', $request->deleted_HolTimSutRepfile_attach);
            $existingFiles = array_filter($existingFiles, function ($file) use ($filesToDelete) {
                return !in_array($file, $filesToDelete);
            });
            }

            // Handle new files
            $newFiles = [];
            if ($request->hasFile('HolTimSutRepfile_attach')) {
            foreach ($request->file('HolTimSutRepfile_attach') as $file) {
                $name = $request->name . 'HolTimSutRepfile_attach' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('upload/'), $name);
                $newFiles[] = $name;
            }
            }

            // Merge existing and new files
            $allFiles = array_merge($existingFiles, $newFiles);
            $document->HolTimSutRepfile_attach = json_encode($allFiles);
            }

            //  temperature mapping protocol report attcment updated
            if (!empty($request->TemMapProCumRepfile_attach) || !empty($request->deleted_TemMapProCumRepfile_attach)) {
            $existingFiles = json_decode($document->TemMapProCumRepfile_attach, true) ?? [];

            // Handle deleted files
            if (!empty($request->deleted_TemMapProCumRepfile_attach)) {
            $filesToDelete = explode(',', $request->deleted_TemMapProCumRepfile_attach);
            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                return !in_array($file, $filesToDelete);
            });
            }

            // Handle new files
            $newFiles = [];
            if ($request->hasFile('TemMapProCumRepfile_attach')) {
            foreach ($request->file('TemMapProCumRepfile_attach') as $file) {
                $name = $request->name . 'TemMapProCumRepfile_attach' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('upload/'), $name);
                $newFiles[] = $name;
            }
            }

            // Merge existing and new files
            $allFiles = array_merge($existingFiles, $newFiles);
            $document->TemMapProCumRepfile_attach = json_encode($allFiles);
            }


            /////////////////////////////////////// New Changes////////////////////////////////////////////////


              if (!empty($request->QualificationProtocol_data_filed) || !empty($request->deleted_QualificationProtocol_data_filed)) {
                $existingFiles = json_decode($document->QualificationProtocol_data_filed, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_QualificationProtocol_data_filed)) {
                $filesToDelete = explode(',', $request->deleted_QualificationProtocol_data_filed);
                $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                    return !in_array($file, $filesToDelete);
                });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('QualificationProtocol_data_filed')) {
                foreach ($request->file('QualificationProtocol_data_filed') as $file) {
                    $name = $request->name . 'QualificationProtocol_data_filed' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->QualificationProtocol_data_filed = json_encode($allFiles);
                }



                ////////////////

                if (!empty($request->QualificationReport_data_filed) || !empty($request->deleted_QualificationReport_data_filed)) {
                    $existingFiles = json_decode($document->QualificationReport_data_filed, true) ?? [];

                    // Handle deleted files
                    if (!empty($request->deleted_QualificationReport_data_filed)) {
                    $filesToDelete = explode(',', $request->deleted_QualificationReport_data_filed);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                    }

                    // Handle new files
                    $newFiles = [];
                    if ($request->hasFile('QualificationReport_data_filed')) {
                    foreach ($request->file('QualificationReport_data_filed') as $file) {
                        $name = $request->name . 'QualificationReport_data_filed' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                    }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $document->QualificationReport_data_filed = json_encode($allFiles);
                }

                ////////////////////////



                  if (!empty($request->Otherdata_data_filed) || !empty($request->deleted_Otherdata_data_filed)) {
                    $existingFiles = json_decode($document->Otherdata_data_filed, true) ?? [];

                    // Handle deleted files
                    if (!empty($request->deleted_Otherdata_data_filed)) {
                    $filesToDelete = explode(',', $request->deleted_Otherdata_data_filed);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                    }

                    // Handle new files
                    $newFiles = [];
                    if ($request->hasFile('Otherdata_data_filed')) {
                    foreach ($request->file('Otherdata_data_filed') as $file) {
                        $name = $request->name . 'Otherdata_data_filed' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                    }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $document->Otherdata_data_filed = json_encode($allFiles);
                }




                /////////////////////////




                  if (!empty($request->compressed_air_sys_protocol) || !empty($request->deleted_compressed_air_sys_protocol)) {
                    $existingFiles = json_decode($document->compressed_air_sys_protocol, true) ?? [];

                    // Handle deleted files
                    if (!empty($request->deleted_compressed_air_sys_protocol)) {
                    $filesToDelete = explode(',', $request->deleted_compressed_air_sys_protocol);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                    }

                    // Handle new files
                    $newFiles = [];
                    if ($request->hasFile('compressed_air_sys_protocol')) {
                    foreach ($request->file('compressed_air_sys_protocol') as $file) {
                        $name = $request->name . 'compressed_air_sys_protocol' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                    }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $document->compressed_air_sys_protocol = json_encode($allFiles);
                }

                /////////////////////////////////////////////////////////////////////



                  if (!empty($request->compressed_air_sys_report) || !empty($request->deleted_compressed_air_sys_report)) {
                    $existingFiles = json_decode($document->compressed_air_sys_report, true) ?? [];

                    // Handle deleted files
                    if (!empty($request->deleted_compressed_air_sys_report)) {
                    $filesToDelete = explode(',', $request->deleted_compressed_air_sys_report);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                    }

                    // Handle new files
                    $newFiles = [];
                    if ($request->hasFile('compressed_air_sys_report')) {
                    foreach ($request->file('compressed_air_sys_report') as $file) {
                        $name = $request->name . 'compressed_air_sys_report' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                    }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $document->compressed_air_sys_report = json_encode($allFiles);
                }

                ///////////////////////////////////////////////////////////////////////


                   $document->new_attachment_data_filed = $request->new_attachment_data_filed;
                   $document->document_number_filed = $request->document_number_filed;
                   

            ///////////////////////////////////////New Changes //////////////////////////////////////////////////

            // bill of matrial tabs

            if (!empty($request->billMatrial) || !empty($request->deleted_billMatrial)) {
                $existingFiles = json_decode($document->billMatrial, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_billMatrial)) {
                $filesToDelete = explode(',', $request->deleted_billMatrial);
                $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                    return !in_array($file, $filesToDelete);
                });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('billMatrial')) {
                foreach ($request->file('billMatrial') as $file) {
                    $name = $request->name . 'billMatrial' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->billMatrial = json_encode($allFiles);
                }
                  //              batch manufactruing details tabs

                if (!empty($request->batchManufacturingBmr) || !empty($request->deleted_batchManufacturingBmr)) {
                    $existingFiles = json_decode($document->batchManufacturingBmr, true) ?? [];

                    // Handle deleted files
                    if (!empty($request->deleted_batchManufacturingBmr)) {
                    $filesToDelete = explode(',', $request->deleted_batchManufacturingBmr);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                    }

                    // Handle new files
                    $newFiles = [];
                    if ($request->hasFile('batchManufacturingBmr')) {
                    foreach ($request->file('batchManufacturingBmr') as $file) {
                        $name = $request->name . 'batchManufacturingBmr' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                    }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $document->batchManufacturingBmr = json_encode($allFiles);
                    }

                // Batch Packing Records


                if (!empty($request->batchPackingRecordBpr) || !empty($request->deleted_batchPackingRecordBpr)) {
                                    $existingFiles = json_decode($document->batchPackingRecordBpr, true) ?? [];

                                    // Handle deleted files
                                    if (!empty($request->deleted_batchPackingRecordBpr)) {
                                    $filesToDelete = explode(',', $request->deleted_batchPackingRecordBpr);
                                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                        return !in_array($file, $filesToDelete);
                                    });
                                    }

                                    // Handle new files
                                    $newFiles = [];
                                    if ($request->hasFile('batchPackingRecordBpr')) {
                                    foreach ($request->file('batchPackingRecordBpr') as $file) {
                                        $name = $request->name . 'batchPackingRecordBpr' . uniqid() . '.' . $file->getClientOriginalExtension();
                                        $file->move(public_path('upload/'), $name);
                                        $newFiles[] = $name;
                                    }
                                    }

                                    // Merge existing and new files
                                    $allFiles = array_merge($existingFiles, $newFiles);
                                    $document->batchPackingRecordBpr = json_encode($allFiles);
                                    }


                    
                 //-------------------- master formula reocrd tabs update

                    if (!empty($request->MasterFormulaRecordBMR) || !empty($request->deleted_MasterFormulaRecordBMR)) {
                        $existingFiles = json_decode($document->MasterFormulaRecordBMR, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_MasterFormulaRecordBMR)) {
                        $filesToDelete = explode(',', $request->deleted_MasterFormulaRecordBMR);
                        $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                            return !in_array($file, $filesToDelete);
                        });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('MasterFormulaRecordBMR')) {
                        foreach ($request->file('MasterFormulaRecordBMR') as $file) {
                            $name = $request->name . 'MasterFormulaRecordBMR' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $file->move(public_path('upload/'), $name);
                            $newFiles[] = $name;
                        }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $document->MasterFormulaRecordBMR = json_encode($allFiles);
                        }
                //-------------------- master formula reocrd tabs update

                    if (!empty($request->MasterPackingRecord) || !empty($request->deleted_MasterPackingRecord)) {
                        $existingFiles = json_decode($document->MasterPackingRecord, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_MasterPackingRecord)) {
                        $filesToDelete = explode(',', $request->deleted_MasterPackingRecord);
                        $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                            return !in_array($file, $filesToDelete);
                        });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('MasterPackingRecord')) {
                        foreach ($request->file('MasterPackingRecord') as $file) {
                            $name = $request->name . 'MasterPackingRecord' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $file->move(public_path('upload/'), $name);
                            $newFiles[] = $name;
                        }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $document->MasterPackingRecord = json_encode($allFiles);
                        }

                //-------------------- Site Master Fileatt reocrd tabs update

                    if (!empty($request->SiteMasterFileatt) || !empty($request->deleted_SiteMasterFileatt)) {
                        $existingFiles = json_decode($document->SiteMasterFileatt, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_SiteMasterFileatt)) {
                        $filesToDelete = explode(',', $request->deleted_SiteMasterFileatt);
                        $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                            return !in_array($file, $filesToDelete);
                        });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('SiteMasterFileatt')) {
                        foreach ($request->file('SiteMasterFileatt') as $file) {
                            $name = $request->name . 'SiteMasterFileatt' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $file->move(public_path('upload/'), $name);
                            $newFiles[] = $name;
                        }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $document->SiteMasterFileatt = json_encode($allFiles);
                        }

                         // Process vaidation Protocol tabs  of matrial tabs

            if (!empty($request->ProValProtocol) || !empty($request->deleted_ProValProtocol)) {
                $existingFiles = json_decode($document->ProValProtocol, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_ProValProtocol)) {
                $filesToDelete = explode(',', $request->deleted_ProValProtocol);
                $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                    return !in_array($file, $filesToDelete);
                });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('ProValProtocol')) {
                foreach ($request->file('ProValProtocol') as $file) {
                    $name = $request->name . 'ProValProtocol' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->ProValProtocol = json_encode($allFiles);
                }

            $document->update();


            // Grid here
            $tds_id = $document->id;
            $employeeJobGrid = TDSDocumentGrid::where(['tds_id' => $tds_id, 'identifier' => 'summaryResult'])->firstOrNew();
            $employeeJobGrid->tds_id = $tds_id;
            $employeeJobGrid->identifier = 'summaryResult';
            $employeeJobGrid->data = json_encode($request->summaryResult);
            $employeeJobGrid->save();

            $employeeJobGrid = TDSDocumentGrid::where(['tds_id' => $tds_id, 'identifier' => 'sampleReconcilation'])->firstOrNew();
            $employeeJobGrid->tds_id = $tds_id;
            $employeeJobGrid->identifier = 'sampleReconcilation';
            $employeeJobGrid->data = json_encode($request->sampleReconcilation);
            $employeeJobGrid->save();

            // DocumentService::handleDistributionGrid($document, $request->distribution);
            try {
                DocumentService::handleDistributionGrid(
                    $document,
                    $request->input('distribution', [])
                );
            } catch (\Throwable $e) {
                report($e);

                toastr()->error($e->getMessage());

                return redirect()
                    ->back()
                    ->withInput();
            }
            $existing_keywords = Keyword::where('document_id', $document->id)->get();

            foreach ($existing_keywords as $existing_keyword) {
                $existing_keyword->delete();
            }

            if (!empty($request->keywords)) {

                foreach ($request->keywords as $key) {
                    $keyword = new Keyword();
                    $keyword->user_id = Auth::user()->id;
                    $keyword->document_id = $document->id;
                    $keyword->keyword = $key;
                    $keyword->save();
                }
            }

            if ($request->training_required == 'yes') {
                $trainning = DocumentTraining::where('document_id', $id)->first();

                if (!$request->trainer) {
                    toastr()->error('Trainer not selected!');
                    return back();
                }

                if (empty($trainning)) {
                    $trainning = new DocumentTraining();
                    $trainning->document_id = $document->id;
                    $trainning->trainer = $request->trainer;
                    $trainning->cbt = $request->cbt;
                    $trainning->type = $request->type;
                    $trainning->comments = $request->comments;
                    $trainning->save();
                } else {
                    $trainning->document_id = $document->id;
                    $trainning->trainer = $request->trainer;
                    $trainning->cbt = $request->cbt;
                    $trainning->type = $request->type;
                    $trainning->comments = $request->comments;
                    $trainning->update();
                }
            }
            if ($lastDocument->document_name != $document->document_name || !empty($request->document_name_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Document Name';
                $history->previous = $lastDocument->document_name;
                $history->current = $document->document_name;
                $history->comment = $request->document_name_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
                $changeControl = OpenStage::where('title', $lastDocument->document_name)->first();
                if ($changeControl) {
                    $changeControl->title = $document->document_name;
                    $changeControl->update();
                }
            }
            if ($lastDocument->short_description != $document->short_description || !empty($request->short_desc_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Short Description';
                $history->previous = $lastDocument->short_description;
                $history->current = $document->short_description;
                $history->comment = $request->short_desc_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->due_dateDoc != $document->due_dateDoc || !empty($request->due_dateDoc_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Due Date';
                $history->previous = $lastDocument->due_dateDoc;
                $history->current = $document->due_dateDoc;
                $history->comment = $request->due_dateDoc_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->sop_type != $document->sop_type || !empty($request->sop_type_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'SOP Type';
                $history->previous = $lastDocument->sop_type;
                $history->current = $document->sop_type;
                $history->comment = $request->sop_type_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->reference_record != $document->reference_record || !empty($request->reference_record_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Reference Record';
                $history->previous = $lastDocument->reference_record;
                $history->current = $document->reference_record;
                $history->comment = $request->reference_record_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->notify_to != $document->notify_to || !empty($request->notify_to_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Notify To';
                $history->previous = $lastDocument->notify_to;
                $history->current = $document->notify_to;
                $history->comment = $request->notify_to_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->description != $document->description || !empty($request->description_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Description';
                $history->previous = $lastDocument->description;
                $history->current = $document->description;
                $history->comment = $request->description_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }


            if ($lastDocument->department_id != $document->department_id || !empty($request->department_id_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Department';
                $history->previous = Department::where('id', $lastDocument->department_id)->value('name');
                $history->current = Department::where('id', $document->department_id)->value('name');
                $history->comment = $request->department_id_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
           
            if ($lastDocument->effective_date != $document->effective_date || !empty($request->effective_date_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Effective Date';
                $history->previous = $lastDocument->effective_date;
                $history->current = $document->effective_date;
                $history->comment = $request->effective_date_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->next_review_date != $document->next_review_date || !empty($request->next_review_date_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Next-Review Date';
                $history->previous = $lastDocument->next_review_date;
                $history->current = $document->next_review_date;
                $history->comment = $request->next_review_date_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->review_period != $document->review_period || !empty($request->review_period_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Review Period';
                $history->previous = $lastDocument->review_period;
                $history->current = $document->review_period;
                $history->comment = $request->review_period_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->revision_type != $document->revision_type || !empty($request->revision_type_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Revision Type';
                $history->previous = $lastDocument->revision_type;
                $history->current = $document->revision_type;
                $history->comment = $request->revision_type_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->major != $document->major || !empty($request->major_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Major';
                $history->previous = $lastDocument->major;
                $history->current = $document->major;
                $history->comment = $request->major_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->minor != $document->minor || !empty($request->minor_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Minor';
                $history->previous = $lastDocument->minor;
                $history->current = $document->minor;
                $history->comment = $request->minor_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->attach_draft_doocument != $document->attach_draft_doocument || !empty($request->attach_draft_doocument_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Draft Document';
                $history->previous = $lastDocument->attach_draft_doocument;
                $history->current = $document->attach_draft_doocument;
                $history->comment = $request->attach_draft_doocument_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->attach_effective_docuement != $document->attach_effective_docuement || !empty($request->attach_effective_docuement_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Effective Document';
                $history->previous = $lastDocument->attach_effective_docuement;
                $history->current = $document->attach_effective_docuement;
                $history->comment = $request->attach_effective_docuement_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->reviewers != $document->reviewers || !empty($request->reviewers_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Reviewers';
                $temp = explode(',', $lastDocument->reviewers);
                $revew = [];
                for ($i = 0; $i < count($temp); $i++) {
                    $dataRe = User::where('id', $temp[$i])->value('name');
                    array_push($revew, $dataRe);
                }
                $temped = explode(',', $document->reviewers);
                $revewnew = [];
                for ($i = 0; $i < count($temp); $i++) {
                    $dataRenew = User::where('id', $temped[$i])->value('name');
                    array_push($revewnew, $dataRenew);
                }

                $history->previous = implode(',', $revew);
                $history->current = implode(',', $revewnew);
                $history->comment = $request->reviewers_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->approvers != $document->approvers || !empty($request->approvers_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Approvers';
                $temp = explode(',', $lastDocument->approvers);
                $revew = [];
                for ($i = 0; $i < count($temp); $i++) {
                    $dataRe = User::where('id', $temp[$i])->value('name');
                    array_push($revew, $dataRe);
                }
                $temped = explode(',', $document->approvers);
                $revewnew = [];
                for ($i = 0; $i < count($temp); $i++) {
                    $dataRenew = User::where('id', $temped[$i])->value('name');
                    array_push($revewnew, $dataRenew);
                }

                $history->previous = implode(',', $revew);
                $history->current = implode(',', $revewnew);
                $history->comment = $request->approvers_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->reviewers_group != $document->reviewers_group || !empty($request->reviewers_group_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Reviewers Group';
                $temp = explode(',', $lastDocument->reviewers_group);
                $revew = [];
                for ($i = 0; $i < count($temp); $i++) {
                    $dataRe = Grouppermission::where('id', $temp[$i])->value('name');
                    array_push($revew, $dataRe);
                }
                $temped = explode(',', $document->reviewers_group);
                $revewnew = [];
                for ($i = 0; $i < count($temp); $i++) {
                    $dataRenew = Grouppermission::where('id', $temped[$i])->value('name');
                    array_push($revewnew, $dataRenew);
                }

                $history->previous = implode(',', $revew);
                $history->current = implode(',', $revewnew);
                $history->comment = $request->reviewers_group_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->approver_group != $document->approver_group || !empty($request->approver_group_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Approver Group';
                $temp = explode(',', $lastDocument->approver_group);
                $revew = [];
                for ($i = 0; $i < count($temp); $i++) {
                    $dataRe = Grouppermission::where('id', $temp[$i])->value('name');
                    array_push($revew, $dataRe);
                }
                $temped = explode(',', $document->approver_group);
                $revewnew = [];
                for ($i = 0; $i < count($temp); $i++) {
                    $dataRenew = Grouppermission::where('id', $temped[$i])->value('name');
                    array_push($revewnew, $dataRenew);
                }

                $history->previous = implode(',', $revew);
                $history->current = implode(',', $revewnew);
                $history->comment = $request->approver_group_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastDocument->revision_summary != $document->revision_summary || !empty($request->revision_summary_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Revision Summery';
                $history->previous = $lastDocument->revision_summary;
                $history->current = $document->revision_summary;
                $history->comment = $request->revision_summary_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }

            $annexure = Annexure::firstOrNew([
                'document_id' => $id
            ]);

            if (!empty($request->serial_number)) {
                $annexure->sno = serialize($request->serial_number);
            }
            if (!empty($request->annexure_number)) {
                $annexure->annexure_no = serialize($request->annexure_number);
            }
            if (!empty($request->annexure_data)) {
                $annexure->annexure_title = serialize($request->annexure_data);
            }
            $annexure->save();

            $documentcontet = DocumentContent::firstOrNew([
                'document_id' => $id
            ]);
            $documentcontet->purpose = $request->purpose;
            $documentcontet->scope = $request->scope;
            $documentcontet->procedure = $request->procedure;
            $documentcontet->revision_summary = $request->revision_summary;
            $documentcontet->safety_precautions = $request->safety_precautions;
            $documentcontet->abbreviation = $request->abbreviation ? serialize($request->abbreviation) : serialize([]);


            // packing validation repo kp
            $documentcontet->generic_PacValRep = $request->generic_PacValRep;
            $documentcontet->PacValRep_product_code = $request->PacValRep_product_code;
            $documentcontet->PacValRep_std_batch = $request->PacValRep_std_batch;
            $documentcontet->PacValRep_category = $request->PacValRep_category;
            $documentcontet->PacValRep_label_claim = $request->PacValRep_label_claim;
            $documentcontet->PacValRep_market = $request->PacValRep_market;
            $documentcontet->PacValRep_shelf_life = $request->PacValRep_shelf_life;
            $documentcontet->PacValRep_bmr_no = $request->PacValRep_bmr_no;
            $documentcontet->PacValRep_mpr_no = $request->PacValRep_mpr_no;

            //study report start
            $documentcontet->study_purpose = $request->study_purpose;
            $documentcontet->study_scope = $request->study_scope;
            $documentcontet->study_attachments = $request->study_attachments;

            $documentcontet->product_name_fpstp = $request->product_name_fpstp;
            $documentcontet->fpstp_testfield = $request->fpstp_testfield;
            $documentcontet->product_name_ipstp = $request->product_name_ipstp;
            $documentcontet->ipstp_testfield = $request->ipstp_testfield;
            $documentcontet->product_name_cvstp = $request->product_name_cvstp;
            $documentcontet->cvstp_testfield = $request->cvstp_testfield;


            //--------------------------- Process Validation Interim Update start ------------------------------------------------------

            $documentcontet->pvir_dosage_form = $request->pvir_dosage_form;
            $documentcontet->pvir_process_validation_interim_report = $request->pvir_process_validation_interim_report;
            $documentcontet->pvir_product_name = $request->pvir_product_name;
            $documentcontet->pvir_report_no = $request->pvir_report_no;
            $documentcontet->pvir_batch_no = $request->pvir_batch_no;
            $documentcontet->generic_pvir = $request->generic_pvir;
            $documentcontet->pvir_product_code = $request->pvir_product_code;
            $documentcontet->pvir_std_batch = $request->pvir_std_batch;
            $documentcontet->pvir_category = $request->pvir_category;
            $documentcontet->pvir_label_claim = $request->pvir_label_claim;
            $documentcontet->pvir_market = $request->pvir_market;
            $documentcontet->pvir_shelf_life = $request->pvir_shelf_life;
            $documentcontet->pvir_bmr_no = $request->pvir_bmr_no;
            $documentcontet->pvir_mfr_no = $request->pvir_mfr_no;

            if (!empty($request->pvir_attachment) || !empty($request->deleted_file_attach)) {
                $existingFiles = json_decode($documentcontet->pvir_attachment, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_file_attach)) {
                    $filesToDelete = explode(',', $request->deleted_file_attach);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('pvir_attachment')) {
                    foreach ($request->file('pvir_attachment') as $file) {
                        $name = $request->name . 'pvir_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $documentcontet->pvir_attachment = json_encode($allFiles);
                }

            $documentcontet->critical_pvir = $request->critical_pvir ? serialize($request->critical_pvir) : serialize([]);
            $documentcontet->In_process_data_pvir = $request->In_process_data_pvir ? serialize($request->In_process_data_pvir) : serialize([]);
            $documentcontet->various_stages_pvir = $request->various_stages_pvir ? serialize($request->various_stages_pvir) : serialize([]);
            $documentcontet->deviation_pvir = $request->deviation_pvir ? serialize($request->deviation_pvir) : serialize([]);
            $documentcontet->change_controlpvir = $request->change_controlpvir ? serialize($request->change_controlpvir) : serialize([]);
            $documentcontet->Summary_pvir = $request->Summary_pvir ? serialize($request->Summary_pvir) : serialize([]);
            $documentcontet->conclusion_pvir = $request->conclusion_pvir ? serialize($request->conclusion_pvir) : serialize([]);
            $documentcontet->report_approvalpvir = $request->report_approvalpvir ? serialize($request->report_approvalpvir) : serialize([]);




            //--------------------------- Process Validation Interim Update end ------------------------------------------------------



            // ----------- Annexure I-Gxp Assessment start--------------------------
            if (!empty($request->annex_I_gxp_attachment) || !empty($request->deleted_anne_attach1)) {
                $existingFiles = json_decode($documentcontet->annex_I_gxp_attachment, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_anne_attach1)) {
                    $filesToDelete = explode(',', $request->deleted_anne_attach1);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('annex_I_gxp_attachment')) {
                    foreach ($request->file('annex_I_gxp_attachment') as $file) {
                        $name = $request->name . 'annex_I_gxp_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $documentcontet->annex_I_gxp_attachment = json_encode($allFiles);
                }

            // ----------- Annexure I-Gxp Assessment end--------------------------

            // ----------- Annexure II-Initial Risk Assessment start--------------------------

            if (!empty($request->annex_II_risk_attachment) || !empty($request->deleted_anne_attach2)) {
                $existingFiles = json_decode($documentcontet->annex_II_risk_attachment, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_anne_attach2)) {
                    $filesToDelete = explode(',', $request->deleted_anne_attach2);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('annex_II_risk_attachment')) {
                    foreach ($request->file('annex_II_risk_attachment') as $file) {
                        $name = $request->name . 'annex_II_risk_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $documentcontet->annex_II_risk_attachment = json_encode($allFiles);
                }


            // ----------- Annexure II-Initial Risk Assessment end--------------------------

            // ----------- Annexure III-ERES Assessment start--------------------------

            if (!empty($request->annex_III_eres_attachment) || !empty($request->deleted_anne_attach3)) {
                $existingFiles = json_decode($documentcontet->annex_III_eres_attachment, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_anne_attach3)) {
                    $filesToDelete = explode(',', $request->deleted_anne_attach3);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('annex_III_eres_attachment')) {
                    foreach ($request->file('annex_III_eres_attachment') as $file) {
                        $name = $request->name . 'annex_III_eres_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $documentcontet->annex_III_eres_attachment = json_encode($allFiles);
                }



            // ----------- Annexure III-ERES Assessment end--------------------------

            // ----------- Annexure IV-Validation Plan start--------------------------


            if (!empty($request->annex_IV_plan_attachment) || !empty($request->deleted_anne_attach4)) {
                $existingFiles = json_decode($documentcontet->annex_IV_plan_attachment, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_anne_attach4)) {
                    $filesToDelete = explode(',', $request->deleted_anne_attach4);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('annex_IV_plan_attachment')) {
                    foreach ($request->file('annex_IV_plan_attachment') as $file) {
                        $name = $request->name . 'annex_IV_plan_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $documentcontet->annex_IV_plan_attachment = json_encode($allFiles);
                }

            // ----------- Annexure IV-Validation Plan end--------------------------

            // ----------- Annexure V-User Requirements Specification start--------------------------

            if (!empty($request->annex_V_user_attachment) || !empty($request->deleted_anne_attach5)) {
                $existingFiles = json_decode($documentcontet->annex_V_user_attachment, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_anne_attach5)) {
                    $filesToDelete = explode(',', $request->deleted_anne_attach5);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('annex_V_user_attachment')) {
                    foreach ($request->file('annex_V_user_attachment') as $file) {
                        $name = $request->name . 'annex_V_user_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $documentcontet->annex_V_user_attachment = json_encode($allFiles);
                }



            // ----------- Annexure V-User Requirements Specification end--------------------------


           // ----------- Annexure VI-Functional Requirement Specification start--------------------------

            if (!empty($request->annex_VI_req_attachment) || !empty($request->deleted_anne_attach6)) {
                $existingFiles = json_decode($documentcontet->annex_VI_req_attachment, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_anne_attach6)) {
                    $filesToDelete = explode(',', $request->deleted_anne_attach6);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

            // Handle new files
            $newFiles = [];
            if ($request->hasFile('annex_VI_req_attachment')) {
                foreach ($request->file('annex_VI_req_attachment') as $file) {
                    $name = $request->name . 'annex_VI_req_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
            }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $documentcontet->annex_VI_req_attachment = json_encode($allFiles);
            }


            // ----------- Annexure VI-Functional Requirement Specification end--------------------------

            // ----------- Annexure VII-Functional Specification start--------------------------

            if (!empty($request->annex_VII_fun_attachment) || !empty($request->deleted_anne_attach7)) {
                $existingFiles = json_decode($documentcontet->annex_VII_fun_attachment, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_anne_attach7)) {
                    $filesToDelete = explode(',', $request->deleted_anne_attach7);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
            $newFiles = [];
            if ($request->hasFile('annex_VII_fun_attachment')) {
                foreach ($request->file('annex_VII_fun_attachment') as $file) {
                    $name = $request->name . 'annex_VII_fun_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
            }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $documentcontet->annex_VII_fun_attachment = json_encode($allFiles);
            }


            // ----------- Annexure VII-Functional Specification end--------------------------

            // ----------- Annexure VIII-Technical Specification start--------------------------

            if (!empty($request->annex_VIII_tech_attachment) || !empty($request->deleted_anne_attach8)) {
                $existingFiles = json_decode($documentcontet->annex_VIII_tech_attachment, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_anne_attach8)) {
                    $filesToDelete = explode(',', $request->deleted_anne_attach8);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

            // Handle new files
            $newFiles = [];
            if ($request->hasFile('annex_VIII_tech_attachment')) {
                foreach ($request->file('annex_VIII_tech_attachment') as $file) {
                    $name = $request->name . 'annex_VIII_tech_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
            }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $documentcontet->annex_VIII_tech_attachment = json_encode($allFiles);
            }



                    // ----------- Annexure VIII-Technical Specification end--------------------------

                    // ----------- Annexure IX Functional Risk Assssment start--------------------------

                    if (!empty($request->annex_IX_risk_attachment) || !empty($request->deleted_anne_attach9)) {
                        $existingFiles = json_decode($documentcontet->annex_IX_risk_attachment, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_anne_attach9)) {
                            $filesToDelete = explode(',', $request->deleted_anne_attach9);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('annex_IX_risk_attachment')) {
                            foreach ($request->file('annex_IX_risk_attachment') as $file) {
                                $name = $request->name . 'annex_IX_risk_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                            // Merge existing and new files
                            $allFiles = array_merge($existingFiles, $newFiles);
                            $documentcontet->annex_IX_risk_attachment = json_encode($allFiles);
                        }


                    // ----------- Annexure IX Functional Risk Assssment end--------------------------

                    // ----------- Annexure X-Design Specification start--------------------------

                    if (!empty($request->annex_X_design_attachment) || !empty($request->deleted_anne_attach10)) {
                        $existingFiles = json_decode($documentcontet->annex_X_design_attachment, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_anne_attach10)) {
                            $filesToDelete = explode(',', $request->deleted_anne_attach10);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('annex_X_design_attachment')) {
                            foreach ($request->file('annex_X_design_attachment') as $file) {
                                $name = $request->name . 'annex_X_design_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                            // Merge existing and new files
                            $allFiles = array_merge($existingFiles, $newFiles);
                            $documentcontet->annex_X_design_attachment = json_encode($allFiles);
                        }




                    // ----------- Annexure X-Design Specification end--------------------------

                    // ----------- Annexure XI-Configuration Specification start--------------------------

                    if (!empty($request->annex_XI_confi_attachment) || !empty($request->deleted_anne_attach11)) {
                        $existingFiles = json_decode($documentcontet->annex_XI_confi_attachment, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_anne_attach11)) {
                            $filesToDelete = explode(',', $request->deleted_anne_attach11);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('annex_XI_confi_attachment')) {
                            foreach ($request->file('annex_XI_confi_attachment') as $file) {
                                $name = $request->name . 'annex_XI_confi_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                            // Merge existing and new files
                            $allFiles = array_merge($existingFiles, $newFiles);
                            $documentcontet->annex_XI_confi_attachment = json_encode($allFiles);
                        }




                    // ----------- Annexure XI-Configuration Specification end--------------------------

                    // ----------- Annexure XII Installation Infrastructure Operational Performance Qualification Protocol start--------------------------

                    if (!empty($request->annex_XII_qua_proto_attachment) || !empty($request->deleted_anne_attach12)) {
                        $existingFiles = json_decode($documentcontet->annex_XII_qua_proto_attachment, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_anne_attach12)) {
                            $filesToDelete = explode(',', $request->deleted_anne_attach12);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('annex_XII_qua_proto_attachment')) {
                            foreach ($request->file('annex_XII_qua_proto_attachment') as $file) {
                                $name = $request->name . 'annex_XII_qua_proto_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                            // Merge existing and new files
                            $allFiles = array_merge($existingFiles, $newFiles);
                            $documentcontet->annex_XII_qua_proto_attachment = json_encode($allFiles);
                        }




                    // ----------- Annexure XII Installation Infrastructure Operational Performance Qualification Protocol end--------------------------

                    // ----------- Annexure XIII Unit Integration Test Script start--------------------------

                    if (!empty($request->annex_XIII_unit_integ_attachment) || !empty($request->deleted_anne_attach13)) {
                        $existingFiles = json_decode($documentcontet->annex_XIII_unit_integ_attachment, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_anne_attach13)) {
                            $filesToDelete = explode(',', $request->deleted_anne_attach13);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('annex_XIII_unit_integ_attachment')) {
                            foreach ($request->file('annex_XIII_unit_integ_attachment') as $file) {
                                $name = $request->name . 'annex_XIII_unit_integ_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                            // Merge existing and new files
                            $allFiles = array_merge($existingFiles, $newFiles);
                            $documentcontet->annex_XIII_unit_integ_attachment = json_encode($allFiles);
                        }




                    // ----------- Annexure XIII Unit Integration Test Script end--------------------------

                    // ----------- Annexure XIV Data Migration Protocol start--------------------------

                    if (!empty($request->annex_XIV_data_migra_attachment) || !empty($request->deleted_anne_attach14)) {
                        $existingFiles = json_decode($documentcontet->annex_XIV_data_migra_attachment, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_anne_attach14)) {
                            $filesToDelete = explode(',', $request->deleted_anne_attach14);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('annex_XIV_data_migra_attachment')) {
                            foreach ($request->file('annex_XIV_data_migra_attachment') as $file) {
                                $name = $request->name . 'annex_XIV_data_migra_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                            // Merge existing and new files
                            $allFiles = array_merge($existingFiles, $newFiles);
                            $documentcontet->annex_XIV_data_migra_attachment = json_encode($allFiles);
                        }




                    // ----------- Annexure XIV Data Migration Protocol end--------------------------

                    // ----------- Annexure XV Data Qualification Protocol start--------------------------

                    if (!empty($request->annex_XV_data_qualif_attachment) || !empty($request->deleted_anne_attach15)) {
                        $existingFiles = json_decode($documentcontet->annex_XV_data_qualif_attachment, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_anne_attach15)) {
                            $filesToDelete = explode(',', $request->deleted_anne_attach15);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('annex_XV_data_qualif_attachment')) {
                            foreach ($request->file('annex_XV_data_qualif_attachment') as $file) {
                                $name = $request->name . 'annex_XV_data_qualif_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                            // Merge existing and new files
                            $allFiles = array_merge($existingFiles, $newFiles);
                            $documentcontet->annex_XV_data_qualif_attachment = json_encode($allFiles);
                        }


                    // ----------- Annexure XV Data Qualification Protocol end--------------------------


                    // rajendra start

                    if (!empty($request->afqpattachement) || !empty($request->deleted_afqpattachement)) {
                        $existingFiles = json_decode($documentcontet->afqpattachement, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_afqpattachement)) {
                            $filesToDelete = explode(',', $request->deleted_afqpattachement);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }
                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('afqpattachement')) {
                            foreach ($request->file('afqpattachement') as $file) {
                                $name = $request->name . 'afqpattachement' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $documentcontet->afqpattachement = json_encode($allFiles);
                    }

                    if (!empty($request->pvpattachement) || !empty($request->deleted_pvpattachement)) {
                        $existingFiles = json_decode($documentcontet->pvpattachement, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_pvpattachement)) {
                            $filesToDelete = explode(',', $request->deleted_pvpattachement);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('pvpattachement')) {
                            foreach ($request->file('pvpattachement') as $file) {
                                $name = $request->name . 'pvpattachement' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $documentcontet->pvpattachement = json_encode($allFiles);
                    }

                    if (!empty($request->AIQPattachement) || !empty($request->deleted_AIQPattachement)) {
                        $existingFiles = json_decode($documentcontet->AIQPattachement, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_AIQPattachement)) {
                            $filesToDelete = explode(',', $request->deleted_AIQPattachement);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('AIQPattachement')) {
                            foreach ($request->file('AIQPattachement') as $file) {
                                $name = $request->name . 'AIQPattachement' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $documentcontet->AIQPattachement = json_encode($allFiles);
                    }

                    if (!empty($request->AOQPattachement) || !empty($request->deleted_AOQPattachement)) {
                        $existingFiles = json_decode($documentcontet->AOQPattachement, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_AOQPattachement)) {
                            $filesToDelete = explode(',', $request->deleted_AOQPattachement);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('AOQPattachement')) {
                            foreach ($request->file('AOQPattachement') as $file) {
                                $name = $request->name . 'AOQPattachement' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $documentcontet->AOQPattachement = json_encode($allFiles);
                    }

                    if (!empty($request->APQPattachement) || !empty($request->deleted_APQPattachement)) {
                        $existingFiles = json_decode($documentcontet->APQPattachement, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_APQPattachement)) {
                            $filesToDelete = explode(',', $request->deleted_APQPattachement);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('APQPattachement')) {
                            foreach ($request->file('APQPattachement') as $file) {
                                $name = $request->name . 'APQPattachement' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $documentcontet->APQPattachement = json_encode($allFiles);
                    }
                    

                    if (!empty($request->htspattachement) || !empty($request->deleted_htspattachement)) {
                        $existingFiles = json_decode($documentcontet->htspattachement, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_htspattachement)) {
                            $filesToDelete = explode(',', $request->deleted_htspattachement);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('htspattachement')) {
                            foreach ($request->file('htspattachement') as $file) {
                                $name = $request->name . 'htspattachement' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $documentcontet->htspattachement = json_encode($allFiles);
                    }
                    

                    if (!empty($request->afqrattachement) || !empty($request->deleted_afqrattachement)) {
                        $existingFiles = json_decode($documentcontet->afqrattachement, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_afqrattachement)) {
                            $filesToDelete = explode(',', $request->deleted_afqrattachement);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('afqrattachement')) {
                            foreach ($request->file('afqrattachement') as $file) {
                                $name = $request->name . 'afqrattachement' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $documentcontet->afqrattachement = json_encode($allFiles);
                    }
                    

                    if (!empty($request->afursattachement) || !empty($request->deleted_afursattachement)) {
                        $existingFiles = json_decode($documentcontet->afursattachement, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_afursattachement)) {
                            $filesToDelete = explode(',', $request->deleted_afursattachement);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('afursattachement')) {
                            foreach ($request->file('afursattachement') as $file) {
                                $name = $request->name . 'afursattachement' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $documentcontet->afursattachement = json_encode($allFiles);
                    }
                    

                    if (!empty($request->aqpattachement) || !empty($request->deleted_aqpattachement)) {
                        $existingFiles = json_decode($documentcontet->aqpattachement, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_aqpattachement)) {
                            $filesToDelete = explode(',', $request->deleted_aqpattachement);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('aqpattachement')) {
                            foreach ($request->file('aqpattachement') as $file) {
                                $name = $request->name . 'aqpattachement' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $documentcontet->aqpattachement = json_encode($allFiles);
                    }
                    

                    if (!empty($request->aqrattachement) || !empty($request->deleted_aqrattachement)) {
                        $existingFiles = json_decode($documentcontet->aqrattachement, true) ?? [];

                        // Handle deleted files
                        if (!empty($request->deleted_aqrattachement)) {
                            $filesToDelete = explode(',', $request->deleted_aqrattachement);
                            $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                                return !in_array($file, $filesToDelete);
                            });
                        }

                        // Handle new files
                        $newFiles = [];
                        if ($request->hasFile('aqrattachement')) {
                            foreach ($request->file('aqrattachement') as $file) {
                                $name = $request->name . 'aqrattachement' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move(public_path('upload/'), $name);
                                $newFiles[] = $name;
                            }
                        }

                        // Merge existing and new files
                        $allFiles = array_merge($existingFiles, $newFiles);
                        $documentcontet->aqrattachement = json_encode($allFiles);
                    }
        

                if (!empty($request->pfmfattachement) || !empty($request->deleted_pfmfattachement)) {
                    $existingFiles = json_decode($documentcontet->pfmfattachement, true) ?? [];

                    // Handle deleted files
                    if (!empty($request->deleted_pfmfattachement)) {
                        $filesToDelete = explode(',', $request->deleted_pfmfattachement);
                        $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                            return !in_array($file, $filesToDelete);
                        });
                    }

                    // Handle new files
                    $newFiles = [];
                    if ($request->hasFile('pfmfattachement')) {
                        foreach ($request->file('pfmfattachement') as $file) {
                            $name = $request->name . 'pfmfattachement' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $file->move(public_path('upload/'), $name);
                            $newFiles[] = $name;
                        }
                    }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $documentcontet->pfmfattachement = json_encode($allFiles);
                }
                

                if (!empty($request->rfmfattachement) || !empty($request->deleted_rfmfattachement)) {
                    $existingFiles = json_decode($documentcontet->rfmfattachement, true) ?? [];

                    // Handle deleted files
                    if (!empty($request->deleted_rfmfattachement)) {
                        $filesToDelete = explode(',', $request->deleted_rfmfattachement);
                        $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                            return !in_array($file, $filesToDelete);
                        });
                    }

                    // Handle new files
                    $newFiles = [];
                    if ($request->hasFile('rfmfattachement')) {
                        foreach ($request->file('rfmfattachement') as $file) {
                            $name = $request->name . 'rfmfattachement' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $file->move(public_path('upload/'), $name);
                            $newFiles[] = $name;
                        }
                    }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $documentcontet->rfmfattachement = json_encode($allFiles);
                }
                

                if (!empty($request->annex_XVI_per_qualif_attachment) || !empty($request->deleted_annex_XVI_per_qualif_attachment)) {
                    $existingFiles = json_decode($documentcontet->annex_XVI_per_qualif_attachment, true) ?? [];

                    // Handle deleted files
                    if (!empty($request->deleted_annex_XVI_per_qualif_attachment)) {
                        $filesToDelete = explode(',', $request->deleted_annex_XVI_per_qualif_attachment);
                        $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                            return !in_array($file, $filesToDelete);
                        });
                    }

                    // Handle new files
                    $newFiles = [];
                    if ($request->hasFile('annex_XVI_per_qualif_attachment')) {
                        foreach ($request->file('annex_XVI_per_qualif_attachment') as $file) {
                            $name = $request->name . 'annex_XVI_per_qualif_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $file->move(public_path('upload/'), $name);
                            $newFiles[] = $name;
                        }
                    }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $documentcontet->annex_XVI_per_qualif_attachment = json_encode($allFiles);
                }

                if (!empty($request->annex_XVII_valid_summ_attachment) || !empty($request->deleted_annex_XVII_valid_summ_attachment)) {
                    $existingFiles = json_decode($documentcontet->annex_XVII_valid_summ_attachment, true) ?? [];

                    // Handle deleted files
                    if (!empty($request->deleted_annex_XVII_valid_summ_attachment)) {
                        $filesToDelete = explode(',', $request->deleted_annex_XVII_valid_summ_attachment);
                        $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                            return !in_array($file, $filesToDelete);
                        });
                    }

                    // Handle new files
                    $newFiles = [];
                    if ($request->hasFile('annex_XVII_valid_summ_attachment')) {
                        foreach ($request->file('annex_XVII_valid_summ_attachment') as $file) {
                            $name = $request->name . 'annex_XVII_valid_summ_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $file->move(public_path('upload/'), $name);
                            $newFiles[] = $name;
                        }
                    }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $documentcontet->annex_XVII_valid_summ_attachment = json_encode($allFiles);
                }
            

                if (!empty($request->annex_XVIII_trac_matri_attachment) || !empty($request->deleted_annex_XVIII_trac_matri_attachment)) {
                    $existingFiles = json_decode($documentcontet->annex_XVIII_trac_matri_attachment, true) ?? [];

                    // Handle deleted files
                    if (!empty($request->deleted_annex_XVIII_trac_matri_attachment)) {
                        $filesToDelete = explode(',', $request->deleted_annex_XVIII_trac_matri_attachment);
                        $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                            return !in_array($file, $filesToDelete);
                        });
                    }

                    // Handle new files
                    $newFiles = [];
                    if ($request->hasFile('annex_XVIII_trac_matri_attachment')) {
                        foreach ($request->file('annex_XVIII_trac_matri_attachment') as $file) {
                            $name = $request->name . 'annex_XVIII_trac_matri_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $file->move(public_path('upload/'), $name);
                            $newFiles[] = $name;
                        }
                    }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $documentcontet->annex_XVIII_trac_matri_attachment = json_encode($allFiles);
                }
            

                if (!empty($request->annex_XIX_syst_retir_attachment) || !empty($request->deleted_annex_XIX_syst_retir_attachment)) {
                    $existingFiles = json_decode($documentcontet->annex_XIX_syst_retir_attachment, true) ?? [];

                    // Handle deleted files
                    if (!empty($request->deleted_annex_XIX_syst_retir_attachment)) {
                        $filesToDelete = explode(',', $request->deleted_annex_XIX_syst_retir_attachment);
                        $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                            return !in_array($file, $filesToDelete);
                        });
                    }

                    // Handle new files
                    $newFiles = [];
                    if ($request->hasFile('annex_XIX_syst_retir_attachment')) {
                        foreach ($request->file('annex_XIX_syst_retir_attachment') as $file) {
                            $name = $request->name . 'annex_XIX_syst_retir_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $file->move(public_path('upload/'), $name);
                            $newFiles[] = $name;
                        }
                    }

                    // Merge existing and new files
                    $allFiles = array_merge($existingFiles, $newFiles);
                    $documentcontet->annex_XIX_syst_retir_attachment = json_encode($allFiles);
                } 

                //rajendra end

             //Equipment hold time study protocol

             $documentcontet->eqp_approval = $request->eqp_approval;
             $documentcontet->eqp_objective = $request->eqp_objective;
             $documentcontet->eqp_scope = $request->eqp_scope;

             if (!empty($request->eqpresponsibility)) {
                 $documentcontet->eqpresponsibility = serialize($request->eqpresponsibility);
             }
             if (!empty($request->eqpdetails)) {
                 $documentcontet->eqpdetails = serialize($request->eqpdetails);
             }

             if (!empty($request->eqpsampling)) {
                 $documentcontet->eqpsampling = serialize($request->eqpsampling);
             }

             if (!empty($request->Samplingprocedure)) {
                 $documentcontet->Samplingprocedure = serialize($request->Samplingprocedure);
             }

             if (!empty($request->AcceptenceCriteria)) {
                 $documentcontet->AcceptenceCriteria = serialize($request->AcceptenceCriteria);
             }

             if (!empty($request->EnvironmentalConditions)) {
                 $documentcontet->EnvironmentalConditions = serialize($request->EnvironmentalConditions);
             }

             if (!empty($request->eqpdetailsdeviation)) {
                 $documentcontet->eqpdetailsdeviation = serialize($request->eqpdetailsdeviation);
             }

             if (!empty($request->eqpdetailschangecontrol)) {
                 $documentcontet->eqpdetailschangecontrol = serialize($request->eqpdetailschangecontrol);
             }

             if (!empty($request->eqpdetailssummary)) {
                 $documentcontet->eqpdetailssummary = serialize($request->eqpdetailssummary);
             }

             if (!empty($request->eqpdetailsconclusion)) {
                 $documentcontet->eqpdetailsconclusion = serialize($request->eqpdetailsconclusion);
             }

             if (!empty($request->eqpdetailstraining)) {
                 $documentcontet->eqpdetailstraining = serialize($request->eqpdetailstraining);
             }

             //Format For Compressed Air And Nitrogen Gas System Report

             $documentcontet->format_approval = $request->format_approval;
             $documentcontet->format_objective = $request->format_objective;
             $documentcontet->format_scope = $request->format_scope;

             if (!empty($request->formatidentification)) {
                 $documentcontet->formatidentification = serialize($request->formatidentification);
             }

             if (!empty($request->executiontteam)) {
                 $documentcontet->executiontteam = serialize($request->executiontteam);
             }

             if (!empty($request->formatdocuments)) {
                 $documentcontet->formatdocuments = serialize($request->formatdocuments);
             }

             if (!empty($request->revalidationtype)) {
                 $documentcontet->revalidationtype = serialize($request->revalidationtype);
             }
             if (!empty($request->RevalidationCriteria)) {
                 $documentcontet->RevalidationCriteria = serialize($request->RevalidationCriteria);
             }

             if (!empty($request->generalconsideration)) {
                 $documentcontet->generalconsideration = serialize($request->generalconsideration);
             }


             if (!empty($request->precautions)) {
                 $documentcontet->precautions = serialize($request->precautions);
             }

             if (!empty($request->calibrationstatus)) {
                 $documentcontet->calibrationstatus = serialize($request->calibrationstatus);
             }


             if (!empty($request->testobservation)) {
                 $documentcontet->testobservation = serialize($request->testobservation);
             }

             if (!empty($request->formatannexure)) {
                 $documentcontet->formatannexure = serialize($request->formatannexure);
             }

             if (!empty($request->formatdeviation)) {
                 $documentcontet->formatdeviation = serialize($request->formatdeviation);
             }

             if (!empty($request->formatcc)) {
                 $documentcontet->formatcc = serialize($request->formatcc);
             }

             if (!empty($request->formatsummary)) {
                 $documentcontet->formatsummary = serialize($request->formatsummary);
             }

             if (!empty($request->formatconclusion)) {
                 $documentcontet->formatconclusion = serialize($request->formatconclusion);
             }



            if (!empty($request->responsibilities)) {
                $documentcontet->responsibilities = serialize($request->responsibilities);
            }

            if (!empty($request->referencesss)) {
                $documentcontet->referencesss = serialize($request->referencesss);
            }

            if (!empty($request->assessment)) {
                $documentcontet->assessment = serialize($request->assessment);
            }

            if (!empty($request->strategy)) {
                $documentcontet->strategy = serialize($request->strategy);
            }

            if (!empty($request->summary_and_findings)) {
                $documentcontet->summary_and_findings = serialize($request->summary_and_findings);
            }

            if (!empty($request->conclusion_and_recommendations)) {
                $documentcontet->conclusion_and_recommendations = serialize($request->conclusion_and_recommendations);
            }
            //study report end

            //study protocol start
            $documentcontet->stprotocol_purpose = $request->stprotocol_purpose;
            $documentcontet->stprotocol_scope = $request->stprotocol_scope;

            if (!empty($request->stresponsibility)) {
                $documentcontet->stresponsibility = serialize($request->stresponsibility);
            }

            if (!empty($request->stdefination)) {
                $documentcontet->stdefination = serialize($request->stdefination);
            }

            if (!empty($request->streferences)) {
                $documentcontet->streferences = serialize($request->streferences);
            }

            if (!empty($request->stbackground)) {
                $documentcontet->stbackground = serialize($request->stbackground);
            }

            if (!empty($request->stassessment)) {
                $documentcontet->stassessment = serialize($request->stassessment);
            }

            if (!empty($request->ststrategy)) {
                $documentcontet->ststrategy = serialize($request->ststrategy);
            }

            if (!empty($request->stsummary)) {
                $documentcontet->stsummary = serialize($request->stsummary);
            }

            if (!empty($request->stconclusion)) {
                $documentcontet->stconclusion = serialize($request->stconclusion);
            }

            if (!empty($request->stannexure)) {
                $documentcontet->stannexure = serialize($request->stannexure);
            }
            if (!empty($request->Referencedocunum)) {
                $documentcontet->Referencedocunum = serialize($request->Referencedocunum);
            }
            //study protocol end


            $documentcontet->equipment_objective = $request->equipment_objective;
            $documentcontet->equipment_scope = $request->equipment_scope;
            $documentcontet->equipment_purpose = $request->equipment_purpose;

            if (!empty($request->euipmentresponsibility)) {
                $documentcontet->euipmentresponsibility = serialize($request->euipmentresponsibility);
            }

            if (!empty($request->eqpAnalyticalReport)) {
                $documentcontet->eqpAnalyticalReport = serialize($request->eqpAnalyticalReport);
            }

            if (!empty($request->eqpdeviation)) {
                $documentcontet->eqpdeviation = serialize($request->eqpdeviation);
            }


            if (!empty($request->eqpchangecontrol)) {
                $documentcontet->eqpchangecontrol = serialize($request->eqpchangecontrol);
            }

            if (!empty($request->eqpsummary)) {
                $documentcontet->eqpsummary = serialize($request->eqpsummary);
            }

            if (!empty($request->eqpconclusion)) {
                $documentcontet->eqpconclusion = serialize($request->eqpconclusion);
            }

            if (!empty($request->eqpreportapproval)) {
                $documentcontet->eqpreportapproval = serialize($request->eqpreportapproval);
            }


            //Process Validation Protocol
            $documentcontet->generic_prvp = $request->generic_prvp;
            $documentcontet->prvp_product_code = $request->prvp_product_code;
            $documentcontet->prvp_std_batch = $request->prvp_std_batch;
            $documentcontet->prvp_category = $request->prvp_category;
            $documentcontet->prvp_label_claim = $request->prvp_label_claim;
            $documentcontet->prvp_market = $request->prvp_market;
            $documentcontet->prvp_shelf_life = $request->prvp_shelf_life;
            $documentcontet->prvp_bmr_no = $request->prvp_bmr_no;
            $documentcontet->prvp_mfr_no = $request->prvp_mfr_no;

            $documentcontet->prvp_purpose = $request->prvp_purpose;
            $documentcontet->prvp_scope = $request->prvp_scope;
            $documentcontet->reason_validation = $request->reason_validation;
            $documentcontet->validation_po_prvp = $request->validation_po_prvp;
            $documentcontet->description_sop_prvp = $request->description_sop_prvp;
            $documentcontet->prvp_procedure = $request->prvp_procedure;

            //gtp
            $documentcontet->gtp_product_material_name = $request->gtp_product_material_name;
            $documentcontet->gtp_test = $request->gtp_test;

            //tds
            $documentcontet->tds_result = $request->tds_result;
            $documentcontet->tds_test_wise = $request->tds_test_wise;

             // htsp
             $documentcontet->htsp_purpose = $request->htsp_purpose;
             $documentcontet->htsp_scope = $request->htsp_scope;

            //  pvp
            $documentcontet->pvp_purpose = $request->pvp_purpose;
            $documentcontet->pvp_scope = $request->pvp_scope;

          // htsp
             $documentcontet->htsp_responsibility = $request->htsp_responsibility ? serialize($request->htsp_responsibility) : serialize([]);
             $documentcontet->htsp_description_of_sop = $request->htsp_description_of_sop ? serialize($request->htsp_description_of_sop) : serialize([]);
             $documentcontet->htsp_specifications = $request->htsp_specifications ? serialize($request->htsp_specifications) : serialize([]);
             $documentcontet->htsp_sampling_analysis = $request->htsp_sampling_analysis ? serialize($request->htsp_sampling_analysis) : serialize([]);
             $documentcontet->htsp_environmental_conditions = $request->htsp_environmental_conditions ? serialize($request->htsp_environmental_conditions) : serialize([]);
             $documentcontet->htsp_sample_quantity_calculation = $request->htsp_sample_quantity_calculation ? serialize($request->htsp_sample_quantity_calculation) : serialize([]);
             $documentcontet->htsp_deviation = $request->htsp_deviation ? serialize($request->htsp_deviation) : serialize([]);
             $documentcontet->htsp_summary = $request->htsp_summary ? serialize($request->htsp_summary) : serialize([]);
             $documentcontet->htsp_conclusion = $request->htsp_conclusion ? serialize($request->htsp_conclusion) : serialize([]);

            //  pvp
             $documentcontet->reasonfor_validationpvp = $request->reasonfor_validationpvp ? serialize($request->reasonfor_validationpvp) : serialize([]);
             $documentcontet->pvp_responsibility = $request->pvp_responsibility ? serialize($request->pvp_responsibility) : serialize([]);
             $documentcontet->pvp_validationpvp = $request->pvp_validationpvp ? serialize($request->pvp_validationpvp) : serialize([]);
             $documentcontet->descriptionsop_pvp = $request->descriptionsop_pvp ? serialize($request->descriptionsop_pvp) : serialize([]);
             $documentcontet->packingmaterial_pvp = $request->packingmaterial_pvp ? serialize($request->packingmaterial_pvp) : serialize([]);
             $documentcontet->equipment_pvp = $request->equipment_pvp ? serialize($request->equipment_pvp) : serialize([]);
             $documentcontet->rationale_pvp = $request->rationale_pvp ? serialize($request->rationale_pvp) : serialize([]);
             $documentcontet->sampling_pvp = $request->sampling_pvp ? serialize($request->sampling_pvp) : serialize([]);
             $documentcontet->critical_pvp = $request->critical_pvp ? serialize($request->critical_pvp) : serialize([]);
             $documentcontet->product_acceptancepvp = $request->product_acceptancepvp ? serialize($request->product_acceptancepvp) : serialize([]);
             $documentcontet->Holdtime_pvp = $request->Holdtime_pvp ? serialize($request->Holdtime_pvp) : serialize([]);
             $documentcontet->cleaning_validationpvp = $request->cleaning_validationpvp ? serialize($request->cleaning_validationpvp) : serialize([]);
             $documentcontet->Stability_studypvp = $request->Stability_studypvp ? serialize($request->Stability_studypvp) : serialize([]);
             $documentcontet->Deviation_pvp = $request->Deviation_pvp ? serialize($request->Deviation_pvp) : serialize([]);
             $documentcontet->Change_controlpvp = $request->Change_controlpvp ? serialize($request->Change_controlpvp) : serialize([]);
             $documentcontet->Summary_pvp = $request->Summary_pvp ? serialize($request->Summary_pvp) : serialize([]);
             $documentcontet->Conclusion_pvp = $request->Conclusion_pvp ? serialize($request->Conclusion_pvp) : serialize([]);


                        // ---------------packing valodation update tabs by kppatel---------------
            $documentcontet->Purpose_PaVaReKp = $request->Purpose_PaVaReKp ? serialize($request->Purpose_PaVaReKp) : serialize([]);
            $documentcontet->Scope_PaVaReKp = $request->Scope_PaVaReKp ? serialize($request->Scope_PaVaReKp) : serialize([]);
            $documentcontet->BatchDetails_PaVaReKp = $request->BatchDetails_PaVaReKp ? serialize($request->BatchDetails_PaVaReKp) : serialize([]);
            $documentcontet->ReferenceDocument_PaVaReKp = $request->ReferenceDocument_PaVaReKp ? serialize($request->ReferenceDocument_PaVaReKp) : serialize([]);
            $documentcontet->PackingMaterialApprovalVendDeat_PaVaReKp = $request->PackingMaterialApprovalVendDeat_PaVaReKp ? serialize($request->PackingMaterialApprovalVendDeat_PaVaReKp) : serialize([]);
            $documentcontet->UsedEquipmentCalibrationQualiSta_PaVaReKp = $request->UsedEquipmentCalibrationQualiSta_PaVaReKp ? serialize($request->UsedEquipmentCalibrationQualiSta_PaVaReKp) : serialize([]);
            $documentcontet->ResultOfPacking_PaVaReKp = $request->ResultOfPacking_PaVaReKp ? serialize($request->ResultOfPacking_PaVaReKp) : serialize([]);
            $documentcontet->CriticalProcessParameters_PaVaReKp = $request->CriticalProcessParameters_PaVaReKp ? serialize($request->CriticalProcessParameters_PaVaReKp) : serialize([]);
            $documentcontet->yield_PaVaReKp = $request->yield_PaVaReKp ? serialize($request->yield_PaVaReKp) : serialize([]);
            $documentcontet->HoldTimeStudy_PaVaReKp = $request->HoldTimeStudy_PaVaReKp ? serialize($request->HoldTimeStudy_PaVaReKp) : serialize([]);
            $documentcontet->CleaningValidation_PaVaReKp = $request->CleaningValidation_PaVaReKp ? serialize($request->CleaningValidation_PaVaReKp) : serialize([]);
            $documentcontet->StabilityStudy_PaVaReKp = $request->StabilityStudy_PaVaReKp ? serialize($request->StabilityStudy_PaVaReKp) : serialize([]);
            $documentcontet->DeviationIfAny_PaVaReKp = $request->DeviationIfAny_PaVaReKp ? serialize($request->DeviationIfAny_PaVaReKp) : serialize([]);
            $documentcontet->ChangeControlifany_PaVaReKp = $request->ChangeControlifany_PaVaReKp ? serialize($request->ChangeControlifany_PaVaReKp) : serialize([]);
            $documentcontet->Summary_PaVaReKp = $request->Summary_PaVaReKp ? serialize($request->Summary_PaVaReKp) : serialize([]);
            $documentcontet->Conclusion_PaVaReKp = $request->Conclusion_PaVaReKp ? serialize($request->Conclusion_PaVaReKp) : serialize([]);
            $documentcontet->ProposedParameters_PaVaReKp = $request->ProposedParameters_PaVaReKp ? serialize($request->ProposedParameters_PaVaReKp) : serialize([]);
            $documentcontet->ReportApproval_PaVaReKp = $request->ReportApproval_PaVaReKp ? serialize($request->ReportApproval_PaVaReKp) : serialize([]);

            //   --starts---------------formate air and nitrogen protcal update tab start

            $documentcontet->Protocolapproval_FoCompAaNirogenkp = $request->Protocolapproval_FoCompAaNirogenkp ? serialize($request->Protocolapproval_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->Objective_FoCompAaNirogenkp = $request->Objective_FoCompAaNirogenkp ? serialize($request->Objective_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->Purpose_FoCompAaNirogenkp = $request->Purpose_FoCompAaNirogenkp ? serialize($request->Purpose_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->Scope_FoCompAaNirogenkp = $request->Scope_FoCompAaNirogenkp ? serialize($request->Scope_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->ExcutionTeamResp_FoCompAaNirogenkp = $request->ExcutionTeamResp_FoCompAaNirogenkp ? serialize($request->ExcutionTeamResp_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->Abbreviations_FoCompAaNirogenkp = $request->Abbreviations_FoCompAaNirogenkp ? serialize($request->Abbreviations_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->EquipmentSystemIde_FoCompAaNirogenkp = $request->EquipmentSystemIde_FoCompAaNirogenkp ? serialize($request->EquipmentSystemIde_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->DocumentFollowed_FoCompAaNirogenkp = $request->DocumentFollowed_FoCompAaNirogenkp ? serialize($request->DocumentFollowed_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->GenralConsPre_FoCompAaNirogenkp = $request->GenralConsPre_FoCompAaNirogenkp ? serialize($request->GenralConsPre_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->RevalidCrite_FoCompAaNirogenkp = $request->RevalidCrite_FoCompAaNirogenkp ? serialize($request->RevalidCrite_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->Precautions_FoCompAaNirogenkp = $request->Precautions_FoCompAaNirogenkp ? serialize($request->Precautions_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->RevalidProcess_FoCompAaNirogenkp = $request->RevalidProcess_FoCompAaNirogenkp ? serialize($request->RevalidProcess_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->AcceptanceCrite_FoCompAaNirogenkp = $request->AcceptanceCrite_FoCompAaNirogenkp ? serialize($request->AcceptanceCrite_FoCompAaNirogenkp) : serialize([]);
            $documentcontet->Annexure_FoCompAaNirogenkp = $request->Annexure_FoCompAaNirogenkp ? serialize($request->Annexure_FoCompAaNirogenkp) : serialize([]);


            $documentcontet->responsibilityprvp = $request->responsibilityprvp ? serialize($request->responsibilityprvp) : serialize([]);
            $documentcontet->prvp_rawmaterial = $request->prvp_rawmaterial ? serialize($request->prvp_rawmaterial) : serialize([]);
            $documentcontet->pripackmaterial = $request->pripackmaterial ? serialize($request->pripackmaterial) : serialize([]);
            $documentcontet->equipCaliQuali = $request->equipCaliQuali ? serialize($request->equipCaliQuali) : serialize([]);
            $documentcontet->rationale_critical = $request->rationale_critical ? serialize($request->rationale_critical) : serialize([]);
            $documentcontet->general_instrument = $request->general_instrument ? serialize($request->general_instrument) : serialize([]);
            $documentcontet->process_flow = $request->process_flow ? serialize($request->process_flow) : serialize([]);
            $documentcontet->diagrammatic = $request->diagrammatic ? serialize($request->diagrammatic) : serialize([]);
            $documentcontet->critical_process = $request->critical_process ? serialize($request->critical_process) : serialize([]);
            $documentcontet->product_acceptance = $request->product_acceptance ? serialize($request->product_acceptance) : serialize([]);
            $documentcontet->holdtime_study = $request->holdtime_study ? serialize($request->holdtime_study) : serialize([]);
            $documentcontet->cleaning_validation = $request->cleaning_validation ? serialize($request->cleaning_validation) : serialize([]);
            $documentcontet->stability_study = $request->stability_study ? serialize($request->stability_study) : serialize([]);
            $documentcontet->deviation = $request->deviation ? serialize($request->deviation) : serialize([]);
            $documentcontet->change_control = $request->change_control ? serialize($request->change_control) : serialize([]);
            $documentcontet->summary_prvp = $request->summary_prvp ? serialize($request->summary_prvp) : serialize([]);
            $documentcontet->conclusion_prvp = $request->conclusion_prvp ? serialize($request->conclusion_prvp) : serialize([]);
            $documentcontet->training_prvp = $request->training_prvp ? serialize($request->training_prvp) : serialize([]);



            //////PRVP End /////////////////

            //---------------------------process Validation Report--------------------------------------------

            $documentcontet->generic_pvr = $request->generic_pvr;
            $documentcontet->product_code_pvr = $request->product_code_pvr;
            $documentcontet->std_batch_pvr = $request->std_batch_pvr;
            $documentcontet->category_pvr = $request->category_pvr;
            $documentcontet->label_claim_pvr = $request->label_claim_pvr;
            $documentcontet->market_pvr = $request->market_pvr;
            $documentcontet->shelf_life_pvr = $request->shelf_life_pvr;
            $documentcontet->bmr_no_pvr = $request->bmr_no_pvr;
            $documentcontet->mfr_no_pvr = $request->mfr_no_pvr;

            $documentcontet->purpose_pvr = $request->purpose_pvr ? serialize($request->purpose_pvr) : serialize([]);
            $documentcontet->scope_pvr = $request->scope_pvr ? serialize($request->scope_pvr) : serialize([]);
            $documentcontet->batchdetail_pvr = $request->batchdetail_pvr ? serialize($request->batchdetail_pvr) : serialize([]);

            $documentcontet->refrence_document_pvr = $request->refrence_document_pvr ? serialize($request->refrence_document_pvr) : serialize([]);
            $documentcontet->active_raw_material_pvr = $request->active_raw_material_pvr ? serialize($request->active_raw_material_pvr) : serialize([]);
            $documentcontet->primary_packingmaterial_pvr = $request->primary_packingmaterial_pvr ? serialize($request->primary_packingmaterial_pvr) : serialize([]);
            $documentcontet->used_equipment_calibration_pvr = $request->used_equipment_calibration_pvr ? serialize($request->used_equipment_calibration_pvr) : serialize([]);


            $documentcontet->result_of_intermediate_pvr = $request->result_of_intermediate_pvr ? serialize($request->result_of_intermediate_pvr) : serialize([]);
            $documentcontet->result_of_finished_product_pvr = $request->result_of_finished_product_pvr ? serialize($request->result_of_finished_product_pvr) : serialize([]);
            $documentcontet->result_of_packing_finished_pvr = $request->result_of_packing_finished_pvr ? serialize($request->result_of_packing_finished_pvr) : serialize([]);
            $documentcontet->criticalprocess_parameter_pvr = $request->criticalprocess_parameter_pvr ? serialize($request->criticalprocess_parameter_pvr) : serialize([]);
            $documentcontet->yield_at_various_stage_pvr = $request->yield_at_various_stage_pvr ? serialize($request->yield_at_various_stage_pvr) : serialize([]);
            $documentcontet->hold_time_study_pvr = $request->hold_time_study_pvr ? serialize($request->hold_time_study_pvr) : serialize([]);

            $documentcontet->cleaningvalidation_pvr = $request->cleaningvalidation_pvr ? serialize($request->cleaningvalidation_pvr) : serialize([]);
            $documentcontet->stability_study_pvr = $request->stability_study_pvr ? serialize($request->stability_study_pvr) : serialize([]);
            $documentcontet->deviation_if_any_pvr = $request->deviation_if_any_pvr ? serialize($request->deviation_if_any_pvr) : serialize([]);
            $documentcontet->changecontrol_pvr = $request->changecontrol_pvr ? serialize($request->changecontrol_pvr) : serialize([]);
            $documentcontet->summary_pvr = $request->summary_pvr ? serialize($request->summary_pvr) : serialize([]);
            $documentcontet->conclusion_pvr = $request->conclusion_pvr ? serialize($request->conclusion_pvr) : serialize([]);

            $documentcontet->proposed_parameter_upcoming_batch_pvr = $request->proposed_parameter_upcoming_batch_pvr ? serialize($request->proposed_parameter_upcoming_batch_pvr) : serialize([]);
            $documentcontet->report_approval_pvr = $request->report_approval_pvr ? serialize($request->report_approval_pvr) : serialize([]);

            //---------------------------process Validation Report--------------------------------------------


            //-----------------------Cleaning Validation protocol-doc ---------------------------------------

            $documentcontet->objective_cvpd = $request->objective_cvpd ? serialize($request->objective_cvpd) : serialize([]);
            $documentcontet->scope_cvpd = $request->scope_cvpd ? serialize($request->scope_cvpd) : serialize([]);
            $documentcontet->purpose_cvpd = $request->purpose_cvpd ? serialize($request->purpose_cvpd) : serialize([]);

            $documentcontet->responsibilities_cvpd = $request->responsibilities_cvpd ? serialize($request->responsibilities_cvpd) : serialize([]);
            $documentcontet->identification_sensitive_product_contamination_cvpd = $request->identification_sensitive_product_contamination_cvpd ? serialize($request->identification_sensitive_product_contamination_cvpd) : serialize([]);
            $documentcontet->matrix_worstcase_approach_cvpd = $request->matrix_worstcase_approach_cvpd ? serialize($request->matrix_worstcase_approach_cvpd) : serialize([]);
            $documentcontet->acceptance_criteria_cvpd = $request->acceptance_criteria_cvpd ? serialize($request->acceptance_criteria_cvpd) : serialize([]);


            $documentcontet->list_equipment_internal_surface_cvpd = $request->list_equipment_internal_surface_cvpd ? serialize($request->list_equipment_internal_surface_cvpd) : serialize([]);
            $documentcontet->identification_clean_surfaces_cvpd = $request->identification_clean_surfaces_cvpd ? serialize($request->identification_clean_surfaces_cvpd) : serialize([]);
            $documentcontet->sampling_method_cvpd = $request->sampling_method_cvpd ? serialize($request->sampling_method_cvpd) : serialize([]);
            $documentcontet->recovery_studies_cvpd = $request->recovery_studies_cvpd ? serialize($request->recovery_studies_cvpd) : serialize([]);
            $documentcontet->calculating_carry_over_cvpd = $request->calculating_carry_over_cvpd ? serialize($request->calculating_carry_over_cvpd) : serialize([]);
            $documentcontet->calculating_rinse_analysis_cvpd = $request->calculating_rinse_analysis_cvpd ? serialize($request->calculating_rinse_analysis_cvpd) : serialize([]);

            $documentcontet->general_procedure_clean_cvpd = $request->general_procedure_clean_cvpd ? serialize($request->general_procedure_clean_cvpd) : serialize([]);
            $documentcontet->analytical_method_validation_cvpd = $request->analytical_method_validation_cvpd ? serialize($request->analytical_method_validation_cvpd) : serialize([]);
            $documentcontet->list_cleaning_sop_cvpd = $request->list_cleaning_sop_cvpd ? serialize($request->list_cleaning_sop_cvpd) : serialize([]);
            $documentcontet->clean_validation_exercise_cvpd = $request->clean_validation_exercise_cvpd ? serialize($request->clean_validation_exercise_cvpd) : serialize([]);
            $documentcontet->evaluation_analytical_result_cvpd = $request->evaluation_analytical_result_cvpd ? serialize($request->evaluation_analytical_result_cvpd) : serialize([]);
            $documentcontet->summary_conclusion_cvpd = $request->summary_conclusion_cvpd ? serialize($request->summary_conclusion_cvpd) : serialize([]);

            $documentcontet->training_cvpd = $request->training_cvpd ? serialize($request->training_cvpd) : serialize([]);
            //-----------------------END Cleaning validation protocol doc---------------------------------------
            //-----------------------Cleaning Validation Report-doc ---------------------------------------

            $documentcontet->objective_cvrd = $request->objective_cvrd ? serialize($request->objective_cvrd) : serialize([]);
            $documentcontet->scope_cvrd = $request->scope_cvrd ? serialize($request->scope_cvrd) : serialize([]);
            $documentcontet->purpose_cvrd = $request->purpose_cvrd ? serialize($request->purpose_cvrd) : serialize([]);
            $documentcontet->responsibilities_cvrd = $request->responsibilities_cvrd ? serialize($request->responsibilities_cvrd) : serialize([]);
            $documentcontet->analysis_methodology_cvrd = $request->analysis_methodology_cvrd ? serialize($request->analysis_methodology_cvrd) : serialize([]);
            $documentcontet->recovery_study_report_cvrd = $request->recovery_study_report_cvrd ? serialize($request->recovery_study_report_cvrd) : serialize([]);
            $documentcontet->acceptance_critria_cvrd = $request->acceptance_critria_cvrd ? serialize($request->acceptance_critria_cvrd) : serialize([]);
            $documentcontet->analytical_report_cvrd = $request->analytical_report_cvrd ? serialize($request->analytical_report_cvrd) : serialize([]);
            $documentcontet->physical_procedure_conformance_check_cvrd = $request->physical_procedure_conformance_check_cvrd ? serialize($request->physical_procedure_conformance_check_cvrd) : serialize([]);
            $documentcontet->conclusion_cvrd = $request->conclusion_cvrd ? serialize($request->conclusion_cvrd) : serialize([]);
           //---------------------- END-Cleaning Validation Report-doc ---------------------------------------

            $documentcontet->responsibility = $request->responsibility ? serialize($request->responsibility) : serialize([]);
            $documentcontet->accountability = $request->accountability ? serialize($request->accountability) : serialize([]);
            // $documentcontet->abbreviation = $request->abbreviation ? serialize($request->abbreviation) : serialize([]);
            $documentcontet->defination = $request->defination ? serialize($request->defination) : serialize([]);
            $documentcontet->reporting = $request->reporting ? serialize($request->reporting) : serialize([]);
            $documentcontet->materials_and_equipments = $request->materials_and_equipments ? serialize($request->materials_and_equipments) : serialize([]);
            $documentcontet->references = $request->references ? serialize($request->references) : serialize([]);
            $documentcontet->ann = $request->ann ? serialize($request->ann) : serialize([]);

            // temperture maping tabs updated
            $documentcontet->ProtocolApproval_TemperMap = $request->ProtocolApproval_TemperMap ? serialize($request->ProtocolApproval_TemperMap) : serialize([]);
            $documentcontet->Objective_TemperMap = $request->Objective_TemperMap ? serialize($request->Objective_TemperMap) : serialize([]);
            $documentcontet->Scope_TemperMap = $request->Scope_TemperMap ? serialize($request->Scope_TemperMap) : serialize([]);
            $documentcontet->AreaValidated_TemperMap = $request->AreaValidated_TemperMap ? serialize($request->AreaValidated_TemperMap) : serialize([]);
            $documentcontet->ValidationTeamResponsibilities_TemperMap = $request->ValidationTeamResponsibilities_TemperMap ? serialize($request->ValidationTeamResponsibilities_TemperMap) : serialize([]);
            $documentcontet->Reference_TemperMap = $request->Reference_TemperMap ? serialize($request->Reference_TemperMap) : serialize([]);
            $documentcontet->DocumentFollowed_TemperMap = $request->DocumentFollowed_TemperMap ? serialize($request->DocumentFollowed_TemperMap) : serialize([]);
            $documentcontet->StudyRationale_TemperMap = $request->StudyRationale_TemperMap ? serialize($request->StudyRationale_TemperMap) : serialize([]);
            $documentcontet->Procedure_TemperMap = $request->Procedure_TemperMap ? serialize($request->Procedure_TemperMap) : serialize([]);
            $documentcontet->CriteriaRevalidation_TemperMap = $request->CriteriaRevalidation_TemperMap ? serialize($request->CriteriaRevalidation_TemperMap) : serialize([]);
            $documentcontet->MaterialDocumentRequired_TemperMap = $request->MaterialDocumentRequired_TemperMap ? serialize($request->MaterialDocumentRequired_TemperMap) : serialize([]);
            $documentcontet->AcceptanceCriteria_TemperMap = $request->AcceptanceCriteria_TemperMap ? serialize($request->AcceptanceCriteria_TemperMap) : serialize([]);
            $documentcontet->TypeofValidation_TemperMap = $request->TypeofValidation_TemperMap ? serialize($request->TypeofValidation_TemperMap) : serialize([]);
            $documentcontet->ObservationResult_TemperMap = $request->ObservationResult_TemperMap ? serialize($request->ObservationResult_TemperMap) : serialize([]);
            $documentcontet->Abbreviations_TemperMap = $request->Abbreviations_TemperMap ? serialize($request->Abbreviations_TemperMap) : serialize([]);
            $documentcontet->DeviationAny_TemperMap = $request->DeviationAny_TemperMap ? serialize($request->DeviationAny_TemperMap) : serialize([]);
            $documentcontet->ChangeControl_TemperMap = $request->ChangeControl_TemperMap ? serialize($request->ChangeControl_TemperMap) : serialize([]);
            $documentcontet->Summary_TemperMap = $request->Summary_TemperMap ? serialize($request->Summary_TemperMap) : serialize([]);
            $documentcontet->Conclusion_TemperMap = $request->Conclusion_TemperMap ? serialize($request->Conclusion_TemperMap) : serialize([]);
            $documentcontet->AttachmentList_TemperMap = $request->AttachmentList_TemperMap ? serialize($request->AttachmentList_TemperMap) : serialize([]);
            $documentcontet->PostApproval_TemperMap = $request->PostApproval_TemperMap ? serialize($request->PostApproval_TemperMap) : serialize([]);

            // hold time  study report  updated

            $documentcontet->Purpose_HoTiStRe = $request->Purpose_HoTiStRe ? serialize($request->Purpose_HoTiStRe) : serialize([]);
            $documentcontet->Scope_HoTiStRe = $request->Scope_HoTiStRe ? serialize($request->Scope_HoTiStRe) : serialize([]);
            $documentcontet->BatchDetails_HoTiStRe = $request->BatchDetails_HoTiStRe ? serialize($request->BatchDetails_HoTiStRe) : serialize([]);
            $documentcontet->ReferenceDocument_HoTiStRe = $request->ReferenceDocument_HoTiStRe ? serialize($request->ReferenceDocument_HoTiStRe) : serialize([]);
            $documentcontet->ResultBulkStage_HoTiStRe = $request->ResultBulkStage_HoTiStRe ? serialize($request->ResultBulkStage_HoTiStRe) : serialize([]);
            $documentcontet->DeviationIfAny_HoTiStRe = $request->DeviationIfAny_HoTiStRe ? serialize($request->DeviationIfAny_HoTiStRe) : serialize([]);
            $documentcontet->Summary_HoTiStRe = $request->Summary_HoTiStRe ? serialize($request->Summary_HoTiStRe) : serialize([]);
            $documentcontet->Conclusion_HoTiStRe = $request->Conclusion_HoTiStRe ? serialize($request->Conclusion_HoTiStRe) : serialize([]);
            $documentcontet->ReportApproval_HoTiStRe = $request->ReportApproval_HoTiStRe ? serialize($request->ReportApproval_HoTiStRe) : serialize([]);

            $documentcontet->hod_comments = $request->hod_comments;

            $files = $request->has('existing_hod_attachments') && is_array($request->existing_hod_attachments) ? array_keys($request->existing_hod_attachments) : [];

            if ($request->has('hod_attachments') && $request->hasFile('hod_attachments')) {
                foreach ($request->file('hod_attachments') as $file) {
                    $name = 'hod_attachments-' . rand(1, 100) . '-' . time() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }

            $documentcontet->hod_attachments = json_encode($files);

            // if ($request->hasfile('references')) {

            //     $image = $request->file('references');

            //     $ext = $image->getClientOriginalExtension();

            //     $image_name = date('y-m-d').'-'.rand().'.'.$ext;

            //     $image->move('upload/document/', $image_name);

            //     $documentcontet->references = $image_name;
            // }
            if (!empty($request->ann)) {
                $documentcontet->ann = serialize($request->ann);
            }

            if (!empty($request->annexuredata)) {
                $documentcontet->annexuredata = serialize($request->annexuredata);
            }
            if (!empty($request->distribution)) {
                $documentcontet->distribution = serialize($request->distribution);
            }

            $documentcontet->save();

            $specification_id = $document->id;

            // $specifications = specifications::where(['specification_id' => $specification_id, 'identifier' => 'specifications'])->firstOrNew();
            // $specifications->specification_id = $specification_id;
            // $specifications->identifier = 'specifications';
            // $specifications->data = json_encode($request->specifications);
            // $specifications->save();

            // $specifications = specifications::where(['specification_id' => $specification_id, 'identifier' => 'specifications_testing'])->firstOrNew();
            // $specifications->specification_id = $specification_id;
            // $specifications->identifier = 'specifications_testing';
            // $specifications->data = json_encode($request->specifications_testing);
            // $specifications->save();

            // $RowSpecification_Data = DocumentGrid::where(['document_type_id' => $document->id, 'identifier' => 'Row_Materail'])->firstOrNew();
            // $RowSpecification_Data->document_type_id = $document->id;
            // $RowSpecification_Data->identifier = 'Row_Materail';
            // $RowSpecification_Data->data = $request->Row_Materail;
            // $RowSpecification_Data->save();

            if ($lastContent->purpose != $documentcontet->purpose || !empty($request->purpose_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Purpose';
                $history->previous = $lastContent->purpose;
                $history->current = $documentcontet->purpose;
                $history->comment = $request->purpose_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastContent->scope != $documentcontet->scope || !empty($request->scope_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Scope';
                $history->previous = $lastContent->scope;
                $history->current = $documentcontet->scope;
                $history->comment = $request->scope_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastContent->responsibility != $documentcontet->responsibility || !empty($request->responsibility_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Responsibility';
                $history->previous = $lastContent->responsibility;
                $history->current = $documentcontet->responsibility;
                $history->comment = $request->responsibility_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastContent->abbreviation != $documentcontet->abbreviation || !empty($request->abbreviation_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Abbreviation';
                $history->previous = $lastContent->abbreviation;
                $history->current = $documentcontet->abbreviation;
                $history->comment = $request->abbreviation_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastContent->defination != $documentcontet->defination || !empty($request->defination_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Defination';
                $history->previous = $lastContent->defination;
                $history->current = $documentcontet->defination;
                $history->comment = $request->defination_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastContent->materials_and_equipments != $documentcontet->materials_and_equipments || !empty($request->materials_and_equipments_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Materials and Equipments';
                $history->previous = $lastContent->materials_and_equipments;
                $history->current = $documentcontet->materials_and_equipments;
                $history->comment = $request->materials_and_equipments_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }

            if ($lastContent->procedure != $documentcontet->procedure || !empty($request->procedure_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Procedure';
                $history->previous = $lastContent->procedure;
                $history->current = $documentcontet->procedure;
                $history->comment = $request->procedure_comment;

                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastContent->reporting != $documentcontet->reporting || !empty($request->reporting_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Reporting';
                $history->previous = $lastContent->reporting;
                $history->current = $documentcontet->reporting;
                $history->comment = $request->reporting_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastContent->references != $documentcontet->references || !empty($request->references_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'References';
                $history->previous = $lastContent->references;
                $history->current = $documentcontet->references;
                $history->comment = $request->references_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }

            if ($lastContent->ann != $documentcontet->ann || !empty($request->ann_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Annexure';
                $history->previous = $lastContent->ann;
                $history->current = $documentcontet->ann;
                $history->comment = $request->ann_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }
            if ($lastContent->distribution != $documentcontet->distribution || !empty($request->distribution_comment)) {
                $history = new DocumentHistory;
                $history->document_id = $id;
                $history->activity_type = 'Distribution';
                $history->previous = $lastContent->distribution;
                $history->current = $documentcontet->distribution;
                $history->comment = $request->distribution_comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = RoleGroup::where('id', Auth::user()->role)->value('name');
                $history->origin_state = $lastDocument->status;
                $history->save();
            }

            $GtpGridData = DocumentGrid::firstOrNew(['document_type_id' =>$document->id, 'identifier' => 'gtp']);
            $GtpGridData->document_type_id = $document->id;
            $GtpGridData->identifier = 'gtp';
            $GtpGridData->data = $request->gtp;
            $GtpGridData->save();


            $RevisionData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_history'])->firstOrNew();
            $RevisionData->document_type_id = $document->id;
            $RevisionData->identifier = 'revision_history';
            $RevisionData->data = $request->revision_history;
            $RevisionData->save();

            $RevisionGridData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_data'])->firstOrNew();
            $RevisionGridData->document_type_id = $document->id;
            $RevisionGridData->identifier = 'revision_data';
            $RevisionGridData->data = $request->revision_data;
            $RevisionGridData->save();

            $RevisionGridInpsData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_inps_data'])->firstOrNew();
            $RevisionGridInpsData->document_type_id = $document->id;
            $RevisionGridInpsData->identifier = 'revision_inps_data';
            $RevisionGridInpsData->data = $request->revision_inps_data;
            $RevisionGridInpsData->save();

            $RevisionGridCvsData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_cvs_data'])->firstOrNew();
            $RevisionGridCvsData->document_type_id = $document->id;
            $RevisionGridCvsData->identifier = 'revision_cvs_data';
            $RevisionGridCvsData->data = $request->revision_cvs_data;
            $RevisionGridCvsData->save();

            $RevisionGridfpstpData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_fpstp_data'])->firstOrNew();
            $RevisionGridfpstpData->document_type_id = $document->id;
            $RevisionGridfpstpData->identifier = 'revision_fpstp_data';
            $RevisionGridfpstpData->data = $request->revision_fpstp_data;
            $RevisionGridfpstpData->save();

            $RevisionGridinpstpData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_inpstp_data'])->firstOrNew();
            $RevisionGridinpstpData->document_type_id = $document->id;
            $RevisionGridinpstpData->identifier = 'revision_inpstp_data';
            $RevisionGridinpstpData->data = $request->revision_inpstp_data;
            $RevisionGridinpstpData->save();

            $RevisionGridcvstpData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_cvstp_data'])->firstOrNew();
            $RevisionGridcvstpData->document_type_id = $document->id;
            $RevisionGridcvstpData->identifier = 'revision_cvstp_data';
            $RevisionGridcvstpData->data = $request->revision_cvstp_data;
            $RevisionGridcvstpData->save();

            $RevisionGridrawmsData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_rawms_data'])->firstOrNew();
            $RevisionGridrawmsData->document_type_id = $document->id;
            $RevisionGridrawmsData->identifier = 'revision_rawms_data';
            $RevisionGridrawmsData->data = $request->revision_rawms_data;
            $RevisionGridrawmsData->save();

            $RevisionGridrawmstpData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_rawmstp_data'])->firstOrNew();
            $RevisionGridrawmstpData->document_type_id = $document->id;
            $RevisionGridrawmstpData->identifier = 'revision_rawmstp_data';
            $RevisionGridrawmstpData->data = $request->revision_rawmstp_data;
            $RevisionGridrawmstpData->save();

            $RevisionGridpamsData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_pams_data'])->firstOrNew();
            $RevisionGridpamsData->document_type_id = $document->id;
            $RevisionGridpamsData->identifier = 'revision_pams_data';
            $RevisionGridpamsData->data = $request->revision_pams_data;
            $RevisionGridpamsData->save();

            $RevisionGridpiasData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_pias_data'])->firstOrNew();
            $RevisionGridpiasData->document_type_id = $document->id;
            $RevisionGridpiasData->identifier = 'revision_pias_data';
            $RevisionGridpiasData->data = $request->revision_pias_data;
            $RevisionGridpiasData->save();

            $RevisionGridmfpsData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_mfps_data'])->firstOrNew();
            $RevisionGridmfpsData->document_type_id = $document->id;
            $RevisionGridmfpsData->identifier = 'revision_mfps_data';
            $RevisionGridmfpsData->data = $request->revision_mfps_data;
            $RevisionGridmfpsData->save();

            $RevisionGridmfpstpData = DocumentGrid ::where(['document_type_id' => $document->id, 'identifier' => 'revision_mfpstp_data'])->firstOrNew();
            $RevisionGridmfpstpData->document_type_id = $document->id;
            $RevisionGridmfpstpData->identifier = 'revision_mfpstp_data';
            $RevisionGridmfpstpData->data = $request->revision_mfpstp_data;
            $RevisionGridmfpstpData->save();


            $ProductSpecification = DocumentGrid::firstOrNew(['document_type_id' =>$document->id, 'identifier' => 'ProductSpecification']);
            $ProductSpecification->document_type_id = $document->id;
            $ProductSpecification->identifier = 'ProductSpecification';
            $ProductSpecification->data = $request->product;
            $ProductSpecification->save();

            $MaterialSpecification = DocumentGrid::firstOrNew(['document_type_id' =>$document->id, 'identifier' => 'MaterialSpecification']);
            $MaterialSpecification->document_type_id = $document->id;
            $MaterialSpecification->identifier = 'MaterialSpecification';
            $MaterialSpecification->data = $request->row_material;
            $MaterialSpecification->save();


            if (!empty($request->file_attach) || !empty($request->deleted_file_attach)) {
                $existingFiles = json_decode($document->file_attach, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_file_attach)) {
                    $filesToDelete = explode(',', $request->deleted_file_attach);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('file_attach')) {
                    foreach ($request->file('file_attach') as $file) {
                        $name = $request->name . 'file_attach' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->file_attach = json_encode($allFiles);
            }


            if (!empty($request->attach_cvpd) || !empty($request->deleted_attach_cvpd)) {
                $existingFiles = json_decode($document->attach_cvpd, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_attach_cvpd)) {
                    $filesToDelete = explode(',', $request->deleted_attach_cvpd);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('attach_cvpd')) {
                    foreach ($request->file('attach_cvpd') as $file) {
                        $name = $request->name . 'attach_cvpd' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->attach_cvpd = json_encode($allFiles);
            }



            if (!empty($request->attachment_srt) || !empty($request->deleted_attachment_srt)) {
                $existingFiles = json_decode($document->attachment_srt, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_attachment_srt)) {
                    $filesToDelete = explode(',', $request->deleted_attachment_srt);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('attachment_srt')) {
                    foreach ($request->file('attachment_srt') as $file) {
                        $name = $request->name . 'attachment_srt' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->attachment_srt = json_encode($allFiles);
            }


            if (!empty($request->attachment_spt) || !empty($request->deleted_attachment_spt)) {
                $existingFiles = json_decode($document->attachment_spt, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_attachment_spt)) {
                    $filesToDelete = explode(',', $request->deleted_attachment_spt);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('attachment_spt')) {
                    foreach ($request->file('attachment_spt') as $file) {
                        $name = $request->name . 'attachment_spt' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->attachment_spt = json_encode($allFiles);
            }

            if (!empty($request->attachment_ehtsr) || !empty($request->deleted_attachment_ehtsr)) {
                $existingFiles = json_decode($document->attachment_ehtsr, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_attachment_ehtsr)) {
                    $filesToDelete = explode(',', $request->deleted_attachment_ehtsr);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('attachment_ehtsr')) {
                    foreach ($request->file('attachment_ehtsr') as $file) {
                        $name = $request->name . 'attachment_ehtsr' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->attachment_ehtsr = json_encode($allFiles);
            }


            if (!empty($request->attachment_ehtsprt) || !empty($request->deleted_attachment_ehtsprt)) {
                $existingFiles = json_decode($document->attachment_ehtsprt, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_attachment_ehtsprt)) {
                    $filesToDelete = explode(',', $request->deleted_attachment_ehtsprt);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('attachment_ehtsprt')) {
                    foreach ($request->file('attachment_ehtsprt') as $file) {
                        $name = $request->name . 'attachment_ehtsprt' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->attachment_ehtsprt = json_encode($allFiles);
            }

            if (!empty($request->attach_comp_nitrogen) || !empty($request->deleted_attach_comp_nitrogen)) {
                $existingFiles = json_decode($document->attach_comp_nitrogen, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_attach_comp_nitrogen)) {
                    $filesToDelete = explode(',', $request->deleted_attach_comp_nitrogen);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('attach_comp_nitrogen')) {
                    foreach ($request->file('attach_comp_nitrogen') as $file) {
                        $name = $request->name . 'attach_comp_nitrogen' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->attach_comp_nitrogen = json_encode($allFiles);
            }

            if (!empty($request->file_attach_vmp) || !empty($request->deleted_file_attach_vmp)) {
                $existingFiles = json_decode($document->file_attach_vmp, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_file_attach_vmp)) {
                    $filesToDelete = explode(',', $request->deleted_file_attach_vmp);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('file_attach_vmp')) {
                    foreach ($request->file('file_attach_vmp') as $file) {
                        $name = $request->name . 'file_attach_vmp' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->file_attach_vmp = json_encode($allFiles);
            }

            if (!empty($request->file_attach_qm) || !empty($request->deleted_file_attach_qm)) {
                $existingFiles = json_decode($document->file_attach_qm, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_file_attach_qm)) {
                    $filesToDelete = explode(',', $request->deleted_file_attach_qm);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('file_attach_qm')) {
                    foreach ($request->file('file_attach_qm') as $file) {
                        $name = $request->name . 'file_attach_qm' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->file_attach_qm = json_encode($allFiles);
            }


            if (!empty($request->procumrepo_file_attach) || !empty($request->deleted_procumrepo_file_attach)) {
                $existingFiles = json_decode($document->procumrepo_file_attach, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_procumrepo_file_attach)) {
                    $filesToDelete = explode(',', $request->deleted_procumrepo_file_attach);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('procumrepo_file_attach')) {
                    foreach ($request->file('procumrepo_file_attach') as $file) {
                        $name = $request->name . 'procumrepo_file_attach' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->procumrepo_file_attach = json_encode($allFiles);
            }


            if (!empty($request->file_attach_pvr) || !empty($request->deleted_file_attach_pvr)) {
                $existingFiles = json_decode($document->file_attach_pvr, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_file_attach_pvr)) {
                    $filesToDelete = explode(',', $request->deleted_file_attach_pvr);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('file_attach_pvr')) {
                    foreach ($request->file('file_attach_pvr') as $file) {
                        $name = $request->name . 'file_attach_pvr' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->file_attach_pvr = json_encode($allFiles);
            }

            if (!empty($request->file_attach_cvrd) || !empty($request->deleted_file_attach_cvrd)) {
                $existingFiles = json_decode($document->file_attach_cvrd, true) ?? [];

                // Handle deleted files
                if (!empty($request->deleted_file_attach_cvrd)) {
                    $filesToDelete = explode(',', $request->deleted_file_attach_cvrd);
                    $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                        return !in_array($file, $filesToDelete);
                    });
                }

                // Handle new files
                $newFiles = [];
                if ($request->hasFile('file_attach_cvrd')) {
                    foreach ($request->file('file_attach_cvrd') as $file) {
                        $name = $request->name . 'file_attach_cvrd' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('upload/'), $name);
                        $newFiles[] = $name;
                    }
                }

                // Merge existing and new files
                $allFiles = array_merge($existingFiles, $newFiles);
                $document->file_attach_cvrd = json_encode($allFiles);
            }


           $document->save();


            toastr()->success('Document Updated');
            if (Helpers::checkRoles(3)) {
                return redirect('doc-details/' . $id);
            } else {
                return redirect('rev-details/' . $id);
            }
        } else {
            toastr()->error('Not working');

            return redirect()->back();
        }

        toastr()->success('Document Updated');

        return redirect()->route('documents.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Document  $document
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $document = Document::find($id);
        $document->delete();
        toastr()->success('Deleted successfully');

        return redirect()->back();
    }


    private function downloadRepeatedPdfCopies($domPdf, int $documentId, int $issuedCopies) {

        $issuedCopies = max(1, $issuedCopies);

        $pdfContent = $domPdf->output();

        $tempDirectory = storage_path('app/temp/document-copies');

        if (!is_dir($tempDirectory)) {
            mkdir($tempDirectory, 0755, true );
        }


        $sourcePdfPath = $tempDirectory . DIRECTORY_SEPARATOR . 'source-' . $documentId . '-' . uniqid() . '.pdf';

        file_put_contents($sourcePdfPath, $pdfContent);

        /*
        |--------------------------------------------------------------------------
        | Create final PDF
        |--------------------------------------------------------------------------
        */

        $finalPdf = new Fpdi();

        try {

            $pageCount = $finalPdf->setSourceFile($sourcePdfPath);

            for ($copyNumber = 1; $copyNumber <= $issuedCopies; $copyNumber++) {
                for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++) {
                    $templateId = $finalPdf->importPage($pageNumber);

                    $pageSize = $finalPdf->getTemplateSize($templateId);

                    $orientation = $pageSize['width'] > $pageSize['height'] ? 'L' : 'P';

                    $finalPdf->AddPage($orientation,
                        [
                            $pageSize['width'],
                            $pageSize['height'],
                        ]
                    );

                    $finalPdf->useTemplate(
                        $templateId, 0, 0,
                        $pageSize['width'],
                        $pageSize['height']
                    );
                }
            }


            $finalPdfContent = $finalPdf->Output('S');

            $fileName = 'SOP-' . $documentId . '-' . $issuedCopies . '-Copies.pdf';


            if (file_exists($sourcePdfPath)) {
                unlink($sourcePdfPath);
            }

            return response(
                $finalPdfContent,
                200,
                [
                    'Content-Type' => 'application/pdf',

                    'Content-Disposition' => 'attachment; filename="' . $fileName . '"',

                    'Content-Length' => strlen($finalPdfContent),
                ]
            );
        } catch (\Throwable $exception) {
            if (file_exists($sourcePdfPath)) {
                unlink($sourcePdfPath);
            }

            throw $exception;
        }
    }
    
    public function viewPdf($id)
    {
      
        set_time_limit(300);
        ini_set('memory_limit', '1024M');

        $depaArr = ['ACC' => 'Accounting', 'ACC3' => 'Accounting',];
        $data = Document::find($id);
        //$data->department = Department::find($data->department_id);
        $department = Department::find(Auth::user()->departmentid);
        $document = Document::find($id);

            // Check revision
        if ($document->revised == 'Yes') {
            $latestRevision = Document::where('revised_doc', $document->id)
                                    ->max('minor');
            $revisionNumber = $latestRevision ? (int)$latestRevision + 1 : 1;
            $revisionNumber = str_pad($revisionNumber, 2, '0', STR_PAD_LEFT);
        } else {
            $revisionNumber = '00';
        }

        // Filter documents by department_id and sop_type_short
        $departmentId = $document->department_id;
        $sopTypeShort = $document->sop_type_short;

        if (!$departmentId) {
            return redirect()->back()->withErrors(['error' => 'Department ID not associated with this document']);
        }

        $documents = Document::where('department_id', $departmentId)
            ->where('sop_type_short', $sopTypeShort)
            ->orderBy('id')
            ->get();

        $counter = 0;
        foreach ($documents as $doc) {
            $counter++;
            $doc->currentId = $counter;

            if ($doc->id == $id) {
                $currentId = $doc->currentId;
            }
        }

        // 🔹 SOP Number Generate
        if ($document->revised == 'Yes') {
            $revisionNumber = str_pad($document->revised_doc, 2, '0', STR_PAD_LEFT);
        } else {
            $revisionNumber = '00';
        }

        if (in_array($document->sop_type_short, ['EOP', 'IOP'])) {
            $sopNumber = "{$document->department_id}/{$document->sop_type_short}/" . str_pad($currentId, 3, '0', STR_PAD_LEFT) . "-{$revisionNumber}";
        } else {
            $sopNumber = "{$document->sop_type_short}/{$document->department_id}/" . str_pad($currentId, 3, '0', STR_PAD_LEFT) . "-{$revisionNumber}";
        }


        if ($department) {
            $data['department_name'] = $department->name;
        } else {
            $data['department_name'] = '';
        }
        $data->department = $department;

        $data['originator'] = User::where('id', $data->originator_id)->value('name');
        $data['originator_email'] = User::where('id', $data->originator_id)->value('email');
        $data['document_type_name'] = DocumentType::where('id', $data->document_type_id)->value('name');
        $data['document_type_code'] = DocumentType::where('id', $data->document_type_id)->value('typecode');

        $data['document_division'] = Division::where('id', $data->division_id)->value('name');
        $data['year'] = Carbon::parse($data->created_at)->format('Y');
        $data['document_content'] = DocumentContent::where('document_id', $id)->first();


      

        $PackingGridData = DocumentGrid::where('document_type_id', $id)->where('identifier', "Packingmaterialdata")->first();
        $PackingDataGrid = ($PackingGridData && isset($PackingGridData->data) && is_string($PackingGridData->data))
            ? json_decode($PackingGridData->data, true)
            : ($PackingGridData && is_array($PackingGridData->data) ? $PackingGridData->data : []);
    
        $GtpData = DocumentGrid::where('document_type_id', $id)->where('identifier', "gtp")->first();
        $GtpGridData = ($GtpData && isset($GtpData->data) && is_string($GtpData->data))
            ? json_decode($GtpData->data, true)
            : ($GtpData && is_array($GtpData->data) ? $GtpData->data : []);

        $RevisionData = DocumentGrid::where('document_type_id', $id)->where('identifier', 'revision_history')->first();

        $RevisionGridData = ($RevisionData && isset($RevisionData->data) && is_string($RevisionData->data)) ? json_decode($RevisionData->data, true)
            : (($RevisionData && isset($RevisionData->data) && is_array($RevisionData->data))
                ? $RevisionData->data
                : []);


        $RevisionInpsData = DocumentGrid::where('document_type_id', $id)
            ->where('identifier', 'revision_inps_data')
            ->first();

        $RevisionGridInpsData = ($RevisionInpsData && isset($RevisionInpsData->data) && is_string($RevisionInpsData->data))
            ? json_decode($RevisionInpsData->data, true)
            : (($RevisionInpsData && isset($RevisionInpsData->data) && is_array($RevisionInpsData->data))
                ? $RevisionInpsData->data
                : []);


        $RevisionCvsData = DocumentGrid::where('document_type_id', $id)
            ->where('identifier', 'revision_cvs_data')
            ->first();

        $RevisionGridCvsData = ($RevisionCvsData && isset($RevisionCvsData->data) && is_string($RevisionCvsData->data))
            ? json_decode($RevisionCvsData->data, true)
            : (($RevisionCvsData && isset($RevisionCvsData->data) && is_array($RevisionCvsData->data))
                ? $RevisionCvsData->data
                : []);


        $RevisionfpstpData = DocumentGrid::where('document_type_id', $id)
            ->where('identifier', 'revision_fpstp_data')
            ->first();

        $RevisionGridfpstpData = ($RevisionfpstpData && isset($RevisionfpstpData->data) && is_string($RevisionfpstpData->data))
            ? json_decode($RevisionfpstpData->data, true)
            : (($RevisionfpstpData && isset($RevisionfpstpData->data) && is_array($RevisionfpstpData->data))
                ? $RevisionfpstpData->data
                : []);


        $RevisioninpstpData = DocumentGrid::where('document_type_id', $id)
            ->where('identifier', 'revision_inpstp_data')
            ->first();

        $RevisionGridinpstpData = ($RevisioninpstpData && isset($RevisioninpstpData->data) && is_string($RevisioninpstpData->data))
            ? json_decode($RevisioninpstpData->data, true) : (($RevisioninpstpData && isset($RevisioninpstpData->data) && is_array($RevisioninpstpData->data)) ? $RevisioninpstpData->data : []);

        $RevisioncvstpData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_cvstp_data")->first();
        $RevisionGridcvstpData = isset($RevisioncvstpData?->data) && is_string($RevisioncvstpData?->data)
            ? json_decode($RevisioncvstpData->data, true)
            : (is_array($RevisioncvstpData?->data) ? $RevisioncvstpData->data : []);

        $RevisionrawmsData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_rawms_data")->first();
        $RevisionGridrawmsData = isset($RevisionrawmsData?->data) && is_string($RevisionrawmsData?->data)
            ? json_decode($RevisionrawmsData->data, true)
            : (is_array($RevisionrawmsData?->data) ? $RevisionrawmsData->data : []);

        $RevisionrawmstpData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_rawmstp_data")->first();
        $RevisionGridrawmstpData = isset($RevisionrawmstpData?->data) && is_string($RevisionrawmstpData?->data)
                ? json_decode($RevisionrawmstpData->data, true) :(is_array($RevisionrawmstpData?->data) ? $RevisionrawmstpData->data:[]);

        $RevisionpamsData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_pams_data")->first();
        $RevisionGridpamsData = isset($RevisionpamsData?->data) && is_string($RevisionpamsData?->data)
                ? json_decode($RevisionpamsData->data, true) :(is_array($RevisionpamsData?->data) ? $RevisionpamsData->data:[]);
        
        $RevisionpiasData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_pias_data")->first();
        $RevisionGridpiasData = isset($RevisionpiasData?->data) && is_string($RevisionpiasData?->data)
                ? json_decode($RevisionpiasData?->data, true) :(is_array($RevisionpiasData?->data) ? $RevisionpiasData?->data:[]);

        $RevisionmfpsData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_mfps_data")->first();
        $RevisionGridmfpsData = isset($RevisionmfpsData?->data) && is_string($RevisionmfpsData?->data)
                ? json_decode($RevisionmfpsData?->data, true) :(is_array($RevisionmfpsData?->data) ? $RevisionmfpsData?->data:[]);

        $RevisionmfpstpData = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_mfpstp_data")->first();
        $RevisionGridmfpstpData = isset($RevisionmfpstpData?->data) && is_string($RevisionmfpstpData?->data)
                ? json_decode($RevisionmfpstpData?->data, true) :(is_array($RevisionmfpstpData?->data) ? $RevisionmfpstpData?->data:[]);

        $summaryResult = TDSDocumentGrid::where('tds_id', $id)->where('identifier', "summaryResult")->first();
        $SummaryDataGrid = isset($summaryResult?->data) && is_string($summaryResult?->data)
            ? json_decode($summaryResult?->data, true) :(is_array($summaryResult?->data) ? $summaryResult?->data:[]);

        $sampleReconcilation = TDSDocumentGrid::where('tds_id', $id)->where('identifier', "sampleReconcilation")->first();
        $sampleReconcilationDataGrid = isset($sampleReconcilation?->data) && is_string($sampleReconcilation?->data)
            ? json_decode($sampleReconcilation?->data, true) :(is_array($sampleReconcilation?->data) ? $sampleReconcilation?->data:[]);



        $specificationsGridData = specifications::where('specification_id', $id)->where('identifier', "specifications_testing")->first();
        $SpecificationDataGrid = $specificationsGridData && isset($specificationsGridData?->data) && is_string($specificationsGridData?->data)
            ? json_decode($specificationsGridData->data, true)
            : ($specificationsGridData && is_array($specificationsGridData?->data) ? $specificationsGridData?->data : []);

        $specifications = specifications::where('specification_id', $id)->where('identifier', "specifications")->first();
        $SpecificationGrid = $specifications && isset($specifications?->data) && is_string($specifications?->data)
            ? json_decode($specifications?->data, true)
            : ($specifications && is_array($specifications?->data) ? $specifications?->data : []);

        $ProductSpecification = DocumentGrid::where('document_type_id', $id)->where('identifier', "ProductSpecification")->first();
        $ProductSpecificationData = $ProductSpecification && isset($ProductSpecification?->data) && is_string($ProductSpecification?->data)
            ? json_decode($ProductSpecification?->data, true)
            : ($ProductSpecification && is_array($ProductSpecification?->data) ? $ProductSpecification?->data : []);
    
        $MaterialSpecification = DocumentGrid::where('document_type_id', $id)->where('identifier', "MaterialSpecification")->first();
        $MaterialSpecificationData = $MaterialSpecification && isset($MaterialSpecification?->data) && is_string($MaterialSpecification?->data)
            ? json_decode($MaterialSpecification?->data, true)
            : ($MaterialSpecification && is_array($MaterialSpecification?->data) ? $MaterialSpecification?->data : []);
    
        $Finished_product_specification = DocumentGrid::where('document_type_id', $id)->where('identifier', "Finished_product_specification")->first();
        $finishedProductSpecificationData = $Finished_product_specification && isset($Finished_product_specification?->data) && is_string($Finished_product_specification?->data)
            ? json_decode($Finished_product_specification->data, true)
            : ($Finished_product_specification && is_array($Finished_product_specification?->data) ? $Finished_product_specification?->data : []);

        $Revision_product_specification = DocumentGrid::where('document_type_id', $id)->where('identifier', "revision_data")->first();
        $RevisionProductSpecificationData = $Revision_product_specification && isset($Revision_product_specification?->data) && is_string($Revision_product_specification?->data)
            ? json_decode($Revision_product_specification?->data, true)
            : ($Revision_product_specification && is_array($Revision_product_specification?->data) ? $Revision_product_specification?->data : []);

        $documentContent = DocumentContent::where('document_id', $id)->first();

        // $attachments = DocumentContent::where('documents', $document->document_type_id)->get();

        $annexures = [];
        if (!empty($documentContent->annexuredata)) {
            $annexures = unserialize($documentContent->annexuredata);
        }
        if (empty($data->document_type_id)) {
            return redirect()->back()->withErrors(['error' => 'Document type ID is missing']);
        }


        $documentContent = DocumentContent::where('document_id', $id)->first();
           $data['document_content'] = $documentContent;

           ///
           $checkAnnexures = [];

            foreach ($annexures as $index => $annexure) {

                $annexureText = trim(
                    str_replace('&nbsp;', '', strip_tags($annexure ?? ''))
                );

                // Empty annexure ko skip MAT karo agar Data Not Found dikhana hai
                // Agar continue karoge to us annexure ka number hi nahi banega

                $annexureNo = $index + 1;

                $mainDocumentNumber = $document->document_number;

                $parts = explode('/', $mainDocumentNumber);

                $departmentCode = $parts[1] ?? '';

                $numberRevision = explode('-', $parts[2] ?? '');

                $documentSequence = $numberRevision[0] ?? '';
                $revision = $numberRevision[1] ?? '00';

                $annexureDocumentNumber =
                    $departmentCode . '/' .
                    $documentSequence . '/F' .
                    $annexureNo . '-' .
                    $revision;

                $checkAnnexures[$index] = [
                    'main_document_number' => $mainDocumentNumber,
                    'annexure_no' => $annexureNo,
                    'annexure_document_number' => $annexureDocumentNumber,
                    'content' => $annexure,
                    'is_empty' => empty($annexureText),
                ];

                //  dd(array_column($checkAnnexures, 'annexure_document_number'));
                $annexureDocumentNumbers = array_column($checkAnnexures,'annexure_document_number');

            }

            ////////

        $viewName = match ($data->document_type_id) {
            'SOP' => 'frontend.documents.pdfpage',
            'BOM' => 'frontend.documents.bom-pdf',
            'FPS' => 'frontend.documents.finished-product-pdf',
            'IPS' => 'frontend.documents.inprocess_s-pdf',
            'CVS' => 'frontend.documents.cleaning_validation_s-pdf',
            'RMS' => 'frontend.documents.raw_ms-pdf',
            'PMS' => 'frontend.documents.package_ms-pdf',
            'PIAS' => 'frontend.documents.product_item-pdf',
            'MFPS' => 'frontend.documents.mfps-pdf',
            'MFPSTP' => 'frontend.documents.mfpstp-pdf',
            'FPSTP' => 'frontend.documents.finished-product-stp-pdf',
            'IPSTP' => 'frontend.documents.inprocess-stp-pdf',
            'CVSTP' => 'frontend.documents.cleaning-validation-stp-pdf',
            'RMSTP' => 'frontend.documents.raw_mstp-pdf',
            'BMR' => 'frontend.documents.bmr-pdf',
            'BPR' => 'frontend.documents.bpr-pdf',
            'SPEC' => 'frontend.documents.spec-pdf',
            'STP' => 'frontend.documents.stp-pdf',
            'TDS' => 'frontend.documents.tds-pdf',
            'GTP' => 'frontend.documents.gtp-pdf',
            default => 'frontend.documents.pdfpage',
        };

        // pdf related work
        $pdf = App::make('dompdf.wrapper');
        $time = Carbon::now();

        ///

        try {
            $pdf = PDF::loadview($viewName, compact('data', 'time', 'document', 'annexures','annexureDocumentNumbers', 'currentId', 'revisionNumber','documentContent','RevisionGridData','GtpGridData','PackingDataGrid','RevisionGridfpstpData',
            'RevisionGridCvsData','RevisionGridInpsData','RevisionGridinpstpData',
            'RevisionGridcvstpData','RevisionGridrawmsData','RevisionGridpiasData','RevisionGridrawmstpData',
            'RevisionGridpamsData','RevisionGridmfpsData','RevisionGridmfpstpData','SummaryDataGrid','sampleReconcilationDataGrid',
            'SpecificationDataGrid','SpecificationGrid','ProductSpecificationData','MaterialSpecificationData','finishedProductSpecificationData','RevisionProductSpecificationData',))
                ->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'isPhpEnabled' => true,
                    'chroot' => [public_path(), base_path()],
                ]);
            $pdf->setPaper('A4');
            $pdf->render();
            $canvas = $pdf->getDomPDF()->getCanvas();
            $canvas->set_default_view('FitB');
            $height = $canvas->get_height();
            $width = $canvas->get_width();

            $canvas->page_script('$pdf->set_opacity(0.2,"Multiply");');

            $watermarkText = strtoupper(Helpers::getDocStatusByStage($data->stage, $data->training_required));

            $font = $pdf->getDomPDF()->getFontMetrics()->get_font("sans-serif", "normal");
            $fontSize = 25;
            $textWidth = $pdf->getDomPDF()->getFontMetrics()->getTextWidth($watermarkText, $font, $fontSize);

            $canvas->page_text(
            ($width - $textWidth) / 2,
            ($height / 2)+50,
            $watermarkText,  
            $font,  
            $fontSize,  
            [0, 0, 0],  
            0.2,  
            6,
            -25
            );

        
            if ($data->documents) {

                $pdfArray = explode(',', $data->documents);
                foreach ($pdfArray as $pdfFile) {
                    $existingPdfPath = public_path('upload/PDF/' . $pdfFile);
                    $permissions = 0644; // Example permission value, change it according to your needs
                    if (file_exists($existingPdfPath)) {
                        // Create a new Dompdf instance
                        $options = new Options();
                        $options->set('chroot', public_path());
                        $options->set('isPhpEnabled', true);
                        $options->set('isRemoteEnabled', true);
                        $options->set('isHtml5ParserEnabled', true);
                        $options->set('allowedFileExtensions', ['pdf']); // Allow PDF file extension

                        $dompdf = new Dompdf($options);

                        chmod($existingPdfPath, $permissions);

                        // Load the existing PDF file
                        $dompdf->loadHtmlFile($existingPdfPath);

                        // Render the PDF
                        $dompdf->render();

                        // Output the PDF to the browser
                        $dompdf->stream();
                    }
                }
            }

          return $pdf->stream($data['document_type_code'] . '_' . $id . '.pdf');
        } catch (\Throwable $e) {
            \Log::error('PDF Generation Error: ' . $e->getMessage(), ['line' => $e->getLine(), 'file' => $e->getFile()]);
            return redirect()->back()->withErrors(['error' => 'PDF generation failed']);
        }
    }

    public function getRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');

        $currentDocument = Document::find($documentId);
        if (!$currentDocument) {
            return response()->json(['error' => 'Document not found'], 404);
        }

        // Get past revisions from Document table
        $revisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();

        // 🛠 Get cc_no from DocumentGrid table (reason ab Document table se aayega)
        $RevisionHistoryData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', "revision_history")
            ->first();

        // Convert JSON data if exists
        $GtpData = [];
        if (!empty($RevisionHistoryData) && isset($RevisionHistoryData->data)) {
            $GtpData = is_string($RevisionHistoryData->data) 
                ? json_decode($RevisionHistoryData->data, true) 
                : (is_array($RevisionHistoryData->data) ? $RevisionHistoryData->data : []);
        }

        $historyData = [];
        foreach ($revisionHistory as $index => $doc) {
            // Stage-based effective date logic
            $shouldShowEffectiveDate = ($doc->stage >= 11);

            // 🛠 cc_no still grid se, reason ab modal wale Document->reason se
            $cc_no = $GtpData[$index]['cc_no'] ?? 'No Data';
            $reason_of_revision = !empty($doc->reason) ? $doc->reason : ($GtpData[$index]['reason_of_revision'] ?? 'No Data');

            $historyData[] = [
                'revision_no' => str_pad($doc->revised_doc, 2, '0', STR_PAD_LEFT),
                'effective_date' => $shouldShowEffectiveDate ? $doc->effective_date : null,
                'cc_no' => $cc_no,
                'reason_of_revision' => $reason_of_revision
            ];
        }

        return response()->json(['revision_history' => $historyData]);
    }

    public function getFPSRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');
    
        // Get the current document
        $currentDocument = Document::find($documentId);
        if (!$currentDocument) {
            return response()->json(['error' => 'Document not found'], 404);
        }
    
        // Get past revisions from Document table
        $revisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();
    
        // 🛠 Get cc_no & reason_of_revision from DocumentGrid table
        $RevisionGridData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', "revision_data")
            ->first();
    
        // Decode stored JSON data
        $GtpData = [];
        if (!empty($RevisionGridData) && isset($RevisionGridData->data)) {
            $GtpData = is_string($RevisionGridData->data) 
                ? json_decode($RevisionGridData->data, true) 
                : (is_array($RevisionGridData->data) ? $RevisionGridData->data : []);
        }
    
        $historyData = [];
        foreach ($revisionHistory as $index => $doc) {
            // Stage-based effective date logic
            $shouldShowEffectiveDate = ($doc->stage >= 11);
    
            // 🛠 Fetch cc_no & reason_of_revision from $GtpData array (if exists)
            $cc_no = $GtpData[$index]['change_ctrl_no'] ?? 'No Data';
            $reason_of_revision = !empty($doc->reason) ? $doc->reason : ($GtpData[$index]['rev_reason'] ?? 'No Data');
            $historyData[] = [
                'rev_no' => str_pad($doc->revised_doc, 2, '0', STR_PAD_LEFT),
                'eff_date' => $shouldShowEffectiveDate ? $doc->effective_date : null,
                'change_ctrl_no' => $cc_no,
                'rev_reason' => $reason_of_revision
            ];
        }
    
        return response()->json(['revision_data' => $historyData]);
    }
    
    public function getINPSRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');
    
        // Get the current document
        $currentDocument = Document::find($documentId);
        if (!$currentDocument) {
            return response()->json(['error' => 'Document not found'], 404);
        }
    
        // Get past revisions from Document table
        $revisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();
    
        // 🛠 Get cc_no & reason_of_revision from DocumentGrid table
        $RevisionGridInpsData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', "revision_inps_data")
            ->first();

        // Decode stored JSON data
        $GtpData = [];
        if (!empty($RevisionGridInpsData) && isset($RevisionGridInpsData->data)) {
            $GtpData = is_string($RevisionGridInpsData->data) 
                ? json_decode($RevisionGridInpsData->data, true) 
                : (is_array($RevisionGridInpsData->data) ? $RevisionGridInpsData->data : []);
        }
    
    
        $historyData = [];
        foreach ($revisionHistory as $index => $doc) {
            // Stage-based effective date logic
            $shouldShowEffectiveDate = ($doc->stage >= 11);
            
            // Fetch cc_no & reason_of_revision from $GtpData array
            $cc_no = $GtpData[$index]['change_ctrl_inps_no'] ?? 'No Data';
            $reason_of_revision = !empty($doc->reason) ? $doc->reason : ($GtpData[$index]['rev_reason_inps'] ?? 'No Data');

            $historyData[] = [
                'rev_inps_no' => str_pad($doc->revised_doc, 2, '0', STR_PAD_LEFT),
                'eff_date_inps' => $shouldShowEffectiveDate ? $doc->effective_date : null,
                'change_ctrl_inps_no' => $cc_no,
                'rev_reason_inps' => $reason_of_revision
            ];
        }
    
        return response()->json(['revision_inps_data' => $historyData]);
    }

    public function getCVSRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');
    
        // Get the current document
        $currentDocument = Document::find($documentId);
        if (!$currentDocument) {
            return response()->json(['error' => 'Document not found'], 404);
        }
    
        // Get past revisions from Document table
        $revisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();
    
        // Get cc_no & reason_of_revision from DocumentGrid table
        $RevisionGridCvsData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', "revision_cvs_data")
            ->first();

        // Decode stored JSON data
        $GtpData = [];
        if (!empty($RevisionGridCvsData) && isset($RevisionGridCvsData->data)) {
            $GtpData = is_string($RevisionGridCvsData->data) 
                ? json_decode($RevisionGridCvsData->data, true) 
                : (is_array($RevisionGridCvsData->data) ? $RevisionGridCvsData->data : []);
        }
    
    
        $historyData = [];
        foreach ($revisionHistory as $index => $doc) {
            // Stage-based effective date logic
            $shouldShowEffectiveDate = ($doc->stage >= 11);
            
            // Fetch cc_no & reason_of_revision from $GtpData array
            $cc_no = $GtpData[$index]['change_ctrl_cvs_no'] ?? 'No Data';
            $reason_of_revision = !empty($doc->reason) ? $doc->reason : ($GtpData[$index]['rev_reason_cvs'] ?? 'No Data');

            $historyData[] = [
                'rev_cvs_no' => str_pad($doc->revised_doc, 2, '0', STR_PAD_LEFT),
                'eff_date_cvs' => $shouldShowEffectiveDate ? $doc->effective_date : null,
                'change_ctrl_cvs_no' => $cc_no,
                'rev_reason_cvs' => $reason_of_revision
            ];
        }
    
        return response()->json(['revision_cvs_data' => $historyData]);
    }

    public function getTDSRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');
        // Get the current document
        $currentDocument = Document::find($documentId);
        if (!$currentDocument) {
            return response()->json(['error' => 'Document not found'], 404);
        }
    
        // Get past revisions from Document table
        $tdsrevisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();

        // Get cc_no & reason_of_revision from DocumentGrid table
        $TDSRevisionHistoryData = TDSDocumentGrid::where('tds_id', $documentId)
        ->where('identifier', "summaryResult")
        ->first();

        // Convert JSON data if exists
        $TDSData = [];
        if (!empty($TDSRevisionHistoryData) && isset($TDSRevisionHistoryData->data)) {
            $TDSData = is_string($TDSRevisionHistoryData->data) 
                ? json_decode($TDSRevisionHistoryData->data, true) 
                : (is_array($TDSRevisionHistoryData->data) ? $TDSRevisionHistoryData->data : []);
        }
    

        $tdshistoryData = [];
        foreach ($tdsrevisionHistory as $index => $doc) {
            // Stage-based effective date logic
            $shouldShowEffectiveDate = ($doc->stage >= 11);
            
            // Fetch cc_no & reason_of_revision from $GtpData array
            $cc_no = $TDSData[$index]['changContNo_tds'] ?? 'No Data';
            $reason_of_revision = !empty($doc->reason) ? $doc->reason : ($TDSData[$index]['reasonRevi_tds'] ?? 'No Data');

            $tdshistoryData[] = [
                'revision_no_tds' => str_pad($doc->revised_doc, 2, '0', STR_PAD_LEFT),
                'effectiveDate_tds' => $shouldShowEffectiveDate ? $doc->effective_date : null,
                'changContNo_tds' => $cc_no,
                'reasonRevi_tds' => $reason_of_revision
            ];
        }
    
        return response()->json(['summaryResult' => $tdshistoryData ]);
    }

    public function getGTPRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');
    
        // Get the current document
        $currentDocument = Document::find($documentId);
        if (!$currentDocument) {
            return response()->json(['error' => 'Document not found'], 404);
        }
    
        // Get past revisions from Document table
        $gtprevisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();

        // Get cc_no & reason_of_revision from DocumentGrid table
        $GTPRevisionHistoryData = DocumentGrid::where('document_type_id', $documentId)
        ->where('identifier', "gtp")
        ->first();

        // Convert JSON data if exists
        $GtpData = [];
        if (!empty($GTPRevisionHistoryData) && isset($GTPRevisionHistoryData->data)) {
            $GtpData = is_string($GTPRevisionHistoryData->data) 
                ? json_decode($GTPRevisionHistoryData->data, true) 
                : (is_array($GTPRevisionHistoryData->data) ? $GTPRevisionHistoryData->data : []);
        }
    

        $gtphistoryData = [];
        foreach ($gtprevisionHistory as $index => $doc) {
            // Stage-based effective date logic
            $shouldShowEffectiveDate = ($doc->stage >= 11);
            
            // Fetch cc_no & reason_of_revision from $GtpData array
            $cc_no = $GtpData[$index]['changContNo_gtp'] ?? 'No Data';
            $reason_of_revision = !empty($doc->reason) ? $doc->reason : ($GtpData[$index]['reasonRevi_gtp'] ?? 'No Data');

            $gtphistoryData[] = [
                'revision_no_gtp' => str_pad($doc->revised_doc, 2, '0', STR_PAD_LEFT),
                'effectiveDate_gtp' => $shouldShowEffectiveDate ? $doc->effective_date : null,
                'changContNo_gtp' => $cc_no,
                'reasonRevi_gtp' => $reason_of_revision
            ];
        }
    
        return response()->json(['gtp' => $gtphistoryData ]);
    }

    public function getMfpRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');
    
        $currentDocument = Document::find($documentId);
        if (!$currentDocument) {
            return response()->json(['error' => 'Document not found'], 404);
        }
    
        // Get past revisions from Document table
        $mfprevisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();
    
        // Get cc_no & reason_of_revision from DocumentGrid table
        $RevisionGridmfpsData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', "revision_mfps_data")
            ->first();
    

        $GtpData = [];
        if (!empty($RevisionGridmfpsData) && isset($RevisionGridmfpsData->data)) {
            $GtpData = is_string($RevisionGridmfpsData->data) 
                ? json_decode($RevisionGridmfpsData->data, true) 
                : (is_array($RevisionGridmfpsData->data) ? $RevisionGridmfpsData->data : []);
        }
    
        $mfphistoryData = [];
        foreach ($mfprevisionHistory as $index => $doc) {
            // Stage-based effective date logic
            $shouldShowEffectiveDate = ($doc->stage >= 11);
            
            // Fetch cc_no & reason_of_revision from $GtpData array
            $cc_no = $GtpData[$index]['change_ctrl_mfps_no'] ?? 'No Data';
            $reason_of_revision = !empty($doc->reason) ? $doc->reason : ($GtpData[$index]['rev_reason_mfps'] ?? 'No Data');

            $mfphistoryData[] = [
                'revision_no' => str_pad($doc->revised_doc, 2, '0', STR_PAD_LEFT),
                'effective_date' => $shouldShowEffectiveDate ? $doc->effective_date : null,
                'change_ctrl_mfps_no' => $cc_no,
                'rev_reason_mfps' => $reason_of_revision
            ];
        }
    
        return response()->json(['revision_mfps_data' => $mfphistoryData]);
    }

    public function getMfpstpRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');
    
        $currentDocument = Document::find($documentId);
        if (!$currentDocument) {
            return response()->json(['error' => 'Document not found'], 404);
        }
    
        // Get past revisions from Document table
        $mfpstprevisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();
    
        // Get cc_no & reason_of_revision from DocumentGrid table
        $RevisionGridmfpstpData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', "revision_mfpstp_data")
            ->first();
    

        $GtpData = [];
        if (!empty($RevisionGridmfpstpData) && isset($RevisionGridmfpstpData->data)) {
            $GtpData = is_string($RevisionGridmfpstpData->data) 
                ? json_decode($RevisionGridmfpstpData->data, true) 
                : (is_array($RevisionGridmfpstpData->data) ? $RevisionGridmfpstpData->data : []);
        }
    
        $mfpstphistoryData = [];
        foreach ($mfpstprevisionHistory as $index => $doc) {
            // Stage-based effective date logic
            $shouldShowEffectiveDate = ($doc->stage >= 11);
            
            // 🛠 Fetch cc_no & reason_of_revision from $GtpData array
            $cc_no = $GtpData[$index]['change_ctrl_mfpstp_no'] ?? 'No Data';
            $reason_of_revision = !empty($doc->reason) ? $doc->reason : ($GtpData[$index]['rev_reason_mfpstp'] ?? 'No Data');

            $mfpstphistoryData[] = [
                'revision_no' => str_pad($doc->revised_doc, 2, '0', STR_PAD_LEFT),
                'effective_date' => $shouldShowEffectiveDate ? $doc->effective_date : null,
                'change_ctrl_mfpstp_no' => $cc_no,
                'rev_reason_mfpstp' => $reason_of_revision
            ];
        }
    
        return response()->json(['revision_mfpstp_data' => $mfpstphistoryData]);
    }

    public function getrawmsRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');
    
        $currentDocument = Document::find($documentId);
        if (!$currentDocument) {
            return response()->json(['error' => 'Document not found'], 404);
        }
    
        // Get past revisions from Document table
        $rawmsrevisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();
    
        // Get cc_no & reason_of_revision from DocumentGrid table
        $RevisionGridrawmsData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', "revision_rawms_data")
            ->first();
    

        $GtpData = [];
        if (!empty($RevisionGridrawmsData) && isset($RevisionGridrawmsData->data)) {
            $GtpData = is_string($RevisionGridrawmsData->data) 
                ? json_decode($RevisionGridrawmsData->data, true) 
                : (is_array($RevisionGridrawmsData->data) ? $RevisionGridrawmsData->data : []);
        }
    
        $rwmshistoryData = [];
        foreach ($rawmsrevisionHistory as $index => $doc) {
            // Stage-based effective date logic
            $shouldShowEffectiveDate = ($doc->stage >= 11);
            
            // Fetch cc_no & reason_of_revision from $GtpData array
            $cc_no = $GtpData[$index]['change_ctrl_rawms_no'] ?? 'No Data';
            $reason_of_revision = !empty($doc->reason) ? $doc->reason : ($GtpData[$index]['rev_reason_rawms'] ?? 'No Data');

            $rwmshistoryData[] = [
                'revision_no' => str_pad($doc->revised_doc, 2, '0', STR_PAD_LEFT),
                'effective_date' => $shouldShowEffectiveDate ? $doc->effective_date : null,
                'change_ctrl_rawms_no' => $cc_no,
                'rev_reason_rawms' => $reason_of_revision
            ];
        }
    
        return response()->json(['revision_rawms_data' => $rwmshistoryData]);
    }

    public function getrawmstpRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');
    
        $currentDocument = Document::find($documentId);
        if (!$currentDocument) {
            return response()->json(['error' => 'Document not found'], 404);
        }
    
        // Get past revisions from Document table
        $rawmstprevisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();
    
        // 🛠 Get cc_no & reason_of_revision from DocumentGrid table
        $RevisionGridrawmstpData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', "revision_rawmstp_data")
            ->first();
    

        $GtpData = [];
        if (!empty($RevisionGridrawmstpData) && isset($RevisionGridrawmstpData->data)) {
            $GtpData = is_string($RevisionGridrawmstpData->data) 
                ? json_decode($RevisionGridrawmstpData->data, true) 
                : (is_array($RevisionGridrawmstpData->data) ? $RevisionGridrawmstpData->data : []);
        }
    
        $rwmstphistoryData = [];
        foreach ($rawmstprevisionHistory as $index => $doc) {
            // Stage-based effective date logic
            $shouldShowEffectiveDate = ($doc->stage >= 11);
            
            //  Fetch cc_no & reason_of_revision from $GtpData array
            $cc_no = $GtpData[$index]['change_ctrl_rawmstp_no'] ?? 'No Data';
            $reason_of_revision = !empty($doc->reason) ? $doc->reason : ($GtpData[$index]['rev_reason_rawmstp'] ?? 'No Data');

            $rwmstphistoryData[] = [
                'revision_no' => str_pad($doc->revised_doc, 2, '0', STR_PAD_LEFT),
                'effective_date' => $shouldShowEffectiveDate ? $doc->effective_date : null,
                'change_ctrl_rawmstp_no' => $cc_no,
                'rev_reason_rawmstp' => $reason_of_revision
            ];
        }
    
        return response()->json(['revision_rawmstp_data' => $rwmstphistoryData]);
    }

    public function getFPStpRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');

        // Current document
        $currentDocument = Document::find($documentId);

        if (!$currentDocument) {
            return response()->json([
                'error' => 'Document not found'
            ], 404);
        }

        // Get previous/current revisions
        $revisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();

        // Get FPSTP revision grid data
        $RevisionGridfpstpData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', 'revision_fpstp_data')
            ->first();

        // Decode grid data
        $GtpData = [];

        if ($RevisionGridfpstpData && !empty($RevisionGridfpstpData->data)) {

            $GtpData = is_string($RevisionGridfpstpData->data)
                ? json_decode($RevisionGridfpstpData->data, true)
                : $RevisionGridfpstpData->data;

            if (!is_array($GtpData)) {
                $GtpData = [];
            }
        }

        // Prepare response
        $historyData = [];

        foreach ($revisionHistory as $index => $doc) {

            $shouldShowEffectiveDate = ((int) $doc->stage >= 11);

            $cc_no = $GtpData[$index]['change_ctrl_fpstp_no'] ?? '';

            $reason_of_revision = !empty($doc->reason)
                ? $doc->reason
                : ($GtpData[$index]['rev_reason_fpstp'] ?? '');

            $historyData[] = [
                'rev_fpstp_no' => str_pad(
                    $doc->revised_doc,
                    2,
                    '0',
                    STR_PAD_LEFT
                ),

                'eff_date_fpstp' => $shouldShowEffectiveDate
                    ? $doc->effective_date
                    : '',

                'change_ctrl_fpstp_no' => $cc_no,

                'rev_reason_fpstp' => $reason_of_revision
            ];
        }

        return response()->json([
            'revision_fpstp_data' => $historyData
        ]);
    }

   
    public function getINPStpRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');

        // Get current document
        $currentDocument = Document::find($documentId);

        if (!$currentDocument) {
            return response()->json([
                'error' => 'Document not found'
            ], 404);
        }

        // Get revision history
        $revisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();

        // Get INPSTP revision grid data
        $RevisionGridinpstpData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', 'revision_inpstp_data')
            ->first();

        // Decode grid data safely
        $GtpData = [];

        if ($RevisionGridinpstpData && !empty($RevisionGridinpstpData->data)) {

            $GtpData = is_string($RevisionGridinpstpData->data)
                ? json_decode($RevisionGridinpstpData->data, true)
                : $RevisionGridinpstpData->data;

            if (!is_array($GtpData)) {
                $GtpData = [];
            }
        }

        // Prepare response data
        $historyData = [];

        foreach ($revisionHistory as $index => $doc) {

            // Effective date will show only after stage 11
            $shouldShowEffectiveDate = ((int) $doc->stage >= 11);

            // Change control number
            $cc_no = $GtpData[$index]['change_ctrl_inpstp_no'] ?? '';

            // Reason of revision
            $reason_of_revision = !empty($doc->reason)
                ? $doc->reason
                : ($GtpData[$index]['rev_reason_inpstp'] ?? '');

            $historyData[] = [
                'rev_inpstp_no' => str_pad(
                    $doc->revised_doc,
                    2,
                    '0',
                    STR_PAD_LEFT
                ),

                'eff_date_inpstp' => $shouldShowEffectiveDate
                    ? $doc->effective_date
                    : '',

                'change_ctrl_inpstp_no' => $cc_no,

                'rev_reason_inpstp' => $reason_of_revision
            ];
        }

        return response()->json([
            'revision_inpstp_data' => $historyData
        ]);
    }

    public function getCVStpRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');

        // Get current document
        $currentDocument = Document::find($documentId);

        if (!$currentDocument) {
            return response()->json([
                'error' => 'Document not found'
            ], 404);
        }

        // Get revision history
        $revisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();

        // Get CVSTP revision grid data
        $RevisionGridcvstpData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', 'revision_cvstp_data')
            ->first();

        // Decode grid data safely
        $GtpData = [];

        if ($RevisionGridcvstpData && !empty($RevisionGridcvstpData->data)) {

            $GtpData = is_string($RevisionGridcvstpData->data)
                ? json_decode($RevisionGridcvstpData->data, true)
                : $RevisionGridcvstpData->data;

            if (!is_array($GtpData)) {
                $GtpData = [];
            }
        }

        // Prepare revision history response
        $historyData = [];

        foreach ($revisionHistory as $index => $doc) {

            // Show effective date only after stage 11
            $shouldShowEffectiveDate = ((int) $doc->stage >= 11);

            // Change control number
            $cc_no = $GtpData[$index]['change_ctrl_cvstp_no'] ?? '';

            // Reason of revision
            $reason_of_revision = !empty($doc->reason)
                ? $doc->reason
                : ($GtpData[$index]['rev_reason_cvstp'] ?? '');

            $historyData[] = [
                'rev_cvstp_no' => str_pad(
                    $doc->revised_doc,
                    2,
                    '0',
                    STR_PAD_LEFT
                ),

                'eff_date_cvstp' => $shouldShowEffectiveDate
                    ? $doc->effective_date
                    : '',

                'change_ctrl_cvstp_no' => $cc_no,

                'rev_reason_cvstp' => $reason_of_revision
            ];
        }

        return response()->json([
            'revision_cvstp_data' => $historyData
        ]);
    }

    
    public function getPAMSRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');

        // Get the current document
        $currentDocument = Document::find($documentId);
        if (!$currentDocument) {
            return response()->json(['error' => 'Document not found'], 404);
        }

        // Get past revisions from Document table
        $revisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();

        // 🛠️ Get cc_no & reason_of_revision from DocumentGrid table
        $RevisionGridpamsData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', "revision_pams_data")
            ->first();

        $GtpData = [];
        if ($RevisionGridpamsData && !empty($RevisionGridpamsData->data)) {
            $GtpData = is_array($RevisionGridpamsData->data)
                ? $RevisionGridpamsData->data
                : (json_decode($RevisionGridpamsData->data, true) ?? []);
        }

        $historyData = [];
        foreach ($revisionHistory as $index => $doc) {
            // Stage-based effective date logic
            $shouldShowEffectiveDate = ($doc->stage >= 11);

            // 🛠️ Fetch cc_no & reason_of_revision from $GtpData array
            $cc_no = $GtpData[$index]['change_ctrl_pams_no'] ?? 'No Data';
            $reason_of_revision = !empty($doc->reason) ? $doc->reason : ($GtpData[$index]['rev_reason_pams'] ?? 'No Data');

            $historyData[] = [
                'rev_pams_no' => str_pad($doc->revised_doc, 2, '0', STR_PAD_LEFT),
                'eff_date_pams' => $shouldShowEffectiveDate ? $doc->effective_date : null,
                'change_ctrl_pams_no' => $cc_no,
                'rev_reason_pams' => $reason_of_revision
            ];
        }

        return response()->json(['revision_pams_data' => $historyData]);
    }

    public function getPIASRevisionHistory(Request $request)
    {
        $documentId = $request->query('document_id');
    
        // Get the current document
        $currentDocument = Document::find($documentId);
        if (!$currentDocument) {
            return response()->json(['error' => 'Document not found'], 404);
        }
    
        // Get past revisions from Document table
        $revisionHistory = Document::where('record', $currentDocument->record)
            ->where('revised_doc', '<=', $currentDocument->revised_doc)
            ->orderBy('revised_doc', 'asc')
            ->get();
    
        // 🛠 Get cc_no & reason_of_revision from DocumentGrid table
        $RevisionGridpiasData = DocumentGrid::where('document_type_id', $documentId)
            ->where('identifier', "revision_pias_data")
            ->first();
        
        
        $GtpData = [];
        if (!empty($RevisionGridpiasData) && isset($RevisionGridpiasData->data)) {
            $GtpData = is_string($RevisionGridpiasData->data) 
                ? json_decode($RevisionGridpiasData->data, true) 
                : (is_array($RevisionGridpiasData->data) ? $RevisionGridpiasData->data : []);
        }
    
    
        $historyData = [];
        foreach ($revisionHistory as $index => $doc) {
            // Stage-based effective date logic
            $shouldShowEffectiveDate = ($doc->stage >= 11);
            
            // 🛠 Fetch cc_no & reason_of_revision from $GtpData array
            $cc_no = $GtpData[$index]['change_ctrl_pias_no'] ?? 'No Data';
            $reason_of_revision = !empty($doc->reason) ? $doc->reason : ($GtpData[$index]['rev_reason_pias'] ?? 'No Data');
    
            $historyData[] = [
                'rev_pias_no' => str_pad($doc->revised_doc, 2, '0', STR_PAD_LEFT),
                'eff_date_pias' => $shouldShowEffectiveDate ? $doc->effective_date : null,
                'change_ctrl_pias_no' => $cc_no,
                'rev_reason_pias' => $reason_of_revision
            ];
        }
    
        return response()->json(['revision_pias_data' => $historyData]);
    }  

    public function getRecordsByType(Request $request)
    {
        $allowedTypes = ['FPS', 'IPS', 'CVS', 'RMS'];

        $records = Document::whereIn('document_type_id', $allowedTypes)
            ->whereNotNull('document_number')
            ->orderBy('id')
            ->pluck('document_number');

        return response()->json($records);

    }

    public function viewAttachments($id)
    {
        $data = Document::find($id);
        $data['document_content'] = DocumentContent::where('document_id', $id)->first();
    
        if (empty($data->document_type_id)) {
            return redirect()->back()->withErrors(['error' => 'Document type ID is missing']);
        }
    
        $viewName = match ($data->document_type_id) {


            'BMR' => 'frontend.documents.bmr-pdf',
            'BOM' => 'frontend.documents.bom-pdf',
            'BPR' => 'frontend.documents.bpr-pdf',


            'QP'=>'frontend.documents.QualificationProtocol-pdf',
            'QR'=> 'frontend.documents.QualificationReport-pdf',
            'OA'=>'frontend.documents.other-attachment-pdf',
            'CASP'=>'frontend.documents.compress-air-system-protocol-pdf',
            'CASR'=>'frontend.documents.compress-air-systemR-pdf',     
         
         
            // 'PROTO' => 'frontend.documents.proto-pdf',
            'STUDYPROTOCOL' => 'frontend.documents.protocol.study_protocol',
            'STUDY' => 'frontend.documents.reports.study_report',
            'EQUIPMENTHOLDREPORT' => 'frontend.documents.reports.equipment_hold_report',
            'TEMPMAPPING' => 'frontend.documents.reports.temperatur-mapping-report',
            // 'REPORT' => 'frontend.documents.report-pdf',
            'PROVALIDRE' => 'frontend.documents.reports.process-validation-report',
            'PROCUMREPORT' => 'frontend.documents.reports.procumreport',
            'REQULIFICATION'=>'frontend.documents.reports.requlification',
            'EQUIPMENTHOLDPROTOCOL' => 'frontend.documents.protocol.equipment_hold_protocol',
            'ANNEQUALPROTO' => 'frontend.documents.protocol.annexure_for_qualification_protocol',
            'ANNEQUALREPORT' =>'frontend.documents.reports.annexure_for_qualification_report',
            'AAEUSERREQUESPECI' => 'frontend.documents.reports.annexure_for_user_requirement_specification_report',
            'PROVALIPROTOCOL'=>'frontend.documents.protocol.provaliprotocol',
            'REQULIFICATIONPROTOCOL'=>'frontend.documents.protocol.requliprotocol',
            'REPORTFORMEDIAFILL'=>'frontend.documents.reports.reportformediafill',
            'PROTOCOLFORMEDIAFILL'=>'frontend.documents.protocol.protocolformediafill',
            'ANNACINQULIPROTOCOL'=>'frontend.documents.protocol.anacinquliprotocol',
            'ANNACOPERQULIPROTOCOL'=>'frontend.documents.protocol.anacoperaquliprotocol',
            'ANNACPERMQULIPROTOCOL'=>'frontend.documents.protocol.anacperquliprotocol',
            'PROVALIINTERRE'=>'frontend.documents.reports.process-interim-report',
            'PACKVALIREPORT'=>'frontend.documents.reports.pack-vali-report',
            'PACKVALIPROTOCOL'=>'frontend.documents.protocol.packvaliprotocol',
            'HOLDTIMESTUDYREPORT'=>'frontend.documents.reports.hold-time-study-report',
            'HOLDTIMESTUDYPROTOCOL'=>'frontend.documents.protocol.hold-time-study-protocol',
            'NGSR'=>' frontend.documents.reports.for-com-air-nitogen-report',
            'NGSP'=>'frontend.documents.protocol.for-com-air-nitogen-protocol',
            'STABILITYPROTOCOL'=>'frontend.documents.protocol.stability-protocol',
            'CLEAVALIPROTODOC' => 'frontend.documents.protocol.cleaning_validation_protocoldoc',
            'CLEAVALIREPORTDOC' => 'frontend.documents.reports.cleaning_validation_reportdoc',

            'ANNIGxPASSES' => 'frontend.documents.csv.anne_I_Gxp_assessment',
            'ANNIIRiskASSES' => 'frontend.documents.csv.ann_II_Initial_risk_assessment',
            'ANNIIIERESASSES' => 'frontend.documents.csv.ann_III_ERES_assessment',
            'ANNIVPlanASSES' => 'frontend.documents.csv.ann_IV_validation_plan',
            'ANNVUserReqSpe' => 'frontend.documents.csv.ann_V_user_req_spec',
            'ANNIXFunRiskASSES' => 'frontend.documents.csv.ann_IX_fun_risk_ass',
            'ANNVIFunReqSpe' => 'frontend.documents.csv.ann_VI_fun_req_spec',
            'ANNVIIFunSpe' => 'frontend.documents.csv.ann_VII_fun_spec',
            'ANNVIIITechSpe' => 'frontend.documents.csv.ann_VIII_tech_spec',
            'ANNXDesignSpe' => 'frontend.documents.csv.ann_X_Des_spec',
            'ANNXIConfiSpe' => 'frontend.documents.csv.ann_XI_confi_spec',
            'ANNXIIQualiProto' => 'frontend.documents.csv.ann_XII_Insta_InfrOperPerqualipro',
            'ANNXIIIUnitInTest' => 'frontend.documents.csv.ann_XIII_unit_Inte_test_scr',
            'ANNXIVDataMigPro' => 'frontend.documents.csv.ann_XIV_data_migr_pro',
            'ANNEXUREXIXSYSTEMRETIREMENT' => 'frontend.documents.csv.ann_XIX_sys_reti',
            'ANNEXUREXVIINSTALLATION' => 'frontend.documents.csv.ann_XVI_Insta_Infr_oper_perfquali',
            'ANNEXUREXVIIVALIDATION' => 'frontend.documents.csv.ann_XVII_vali_sum_rep',
            'ANNEXUREXVIIITRACEABILITYMATRIX' => 'frontend.documents.csv.ann_XVIII_trace_matr',
            'ANNXVPerfQualif' => 'frontend.documents.csv.ann_XV_data_quali_pro',
            'MAForRec' => 'frontend.documents.csv.mast_for_rec',
            'MAPacRec' => 'frontend.documents.csv.Mast_pac_rec',
            'QM' => 'frontend.documents.csv.quality_manual',
            'SMF' => 'frontend.documents.csv.site_master_file',
            'VMP' => 'frontend.documents.csv.valid_master_plan',
            default => 'NA',
        };

        $attachmentFields = [
            'BMR' => 'bmrattachment',

             'QP'=>'otherAttchment',
            'QR'=> 'QRAttchment',
            'OA'=>'QPAttchment',
            'CASP'=>'CASPAttachment',
            'CASR'=>'CASRAttachment',     
         

            
            // 'BPR' => 'bprattachment',
            // 'PROTO' => 'protoattachment',
            'STUDYPROTOCOL' => 'studyattachment',
            'STUDY' => 'studyattachment',
            'EQUIPMENTHOLDREPORT' => 'studyattachment',
            'TEMPMAPPING' => 'studyattachment',
            // 'REPORT' => 'studyattachment',
            'PROCUMREPORT' => 'studyattachment',
            'REQULIFICATION' => 'studyattachment',
            'EQUIPMENTHOLDPROTOCOL' => 'studyattachment',
            'AAEUSERREQUESPECI' => 'studyattachment',
            'PROVALIPROTOCOL' => 'studyattachment',
            'REQULIFICATIONPROTOCOL' => 'studyattachment',
            'REPORTFORMEDIAFILL' => 'studyattachment',
            'ANNACINQULIPROTOCOL' => 'studyattachment',
            'PROTOCOLFORMEDIAFILL' => 'studyattachment',
            'ANNACOPERQULIPROTOCOL' => 'studyattachment',
            'ANNACPERMQULIPROTOCOL' => 'studyattachment',
            'PROVALIINTERRE' => 'studyattachment',
            'PACKVALIREPORT' => 'studyattachment',
            'NGSR' => 'studyattachment',
            'NGSP' => 'studyattachment',
            'STABILITYPROTOCOL' => 'studyattachment',
            'CLEAVALIPROTODOC' => 'studyattachment',
            'CLEAVALIREPORTDOC' => 'studyattachment',
            'ANNEQUALPROTO' => 'annexureattachment',
            'ANNEQUALREPORT' => 'annexurereportattachment',
            'PROVALIDRE' => 'validationreportattachment',
            'PACKVALIPROTOCOL' => 'pvpattachement',
            'HOLDTIMESTUDYPROTOCOL'=>'htspattachement',
            'HOLDTIMESTUDYREPORT'=>'htspattachement',

            'ANNIGxPASSES' => 'annex_I_gxp_attachment',
            'ANNIIRiskASSES' => 'annex_II_risk_attachment',
            'ANNIIIERESASSES' => 'annex_III_eres_attachment',
            'ANNIVPlanASSES' => 'annex_IV_plan_attachment',
            'ANNVUserReqSpe' => 'annex_V_user_attachment',
            'ANNIXFunRiskASSES' => 'annex_IX_risk_attachment',
            'ANNVIFunReqSpe' => 'annex_VI_req_attachment',
            'ANNVIIFunSpe' => 'annex_VII_fun_attachment',
            'ANNVIIITechSpe' => 'annex_VIII_tech_attachment',
            'ANNXDesignSpe' => 'annex_X_design_attachment',
            'ANNXIConfiSpe' => 'annex_XI_confi_attachment',
            'ANNXIIQualiProto' => 'annex_XII_qua_proto_attachment',
            'ANNXIIIUnitInTest' => 'annex_XIII_unit_integ_attachment',
            'ANNXIVDataMigPro' => 'annex_XIV_data_migra_attachment',
            'ANNEXUREXIXSYSTEMRETIREMENT' => 'annex_XIX_syst_retir_attachment',
            'ANNEXUREXVIINSTALLATION' => 'annex_XVI_per_qualif_attachment',
            'ANNEXUREXVIIVALIDATION' => 'annex_XVII_valid_summ_attachment',
            'ANNEXUREXVIIITRACEABILITYMATRIX' => 'annex_XVIII_trac_matri_attachment',
            'MAForRec' => 'MasterFormulaRecordBMR',
            'MAPacRec' => 'MasterPackingRecord',
            'QM' => 'file_attach_qm',
            'SMF' => 'SiteMasterFileatt',
            'VMP' => 'file_attach_vmp',



            ''


        ];
    
        $attachments = [];
    
        if (isset($attachmentFields[$data->document_type_id])) {
            $attachmentField = $attachmentFields[$data->document_type_id];
            
            if (!empty($data['document_content']->$attachmentField)) {
                $decoded = json_decode($data['document_content']->$attachmentField, true);
                if (is_array($decoded)) {
                    $attachments = $decoded;
                }
            }
        }
    
        return view($viewName, compact('data', 'attachments'));
    }

    public function previewAttachmentWithBatchNo(Request $request, $id)
    {
        $document = Document::findOrFail($id);

        // SOP report mein Batch No. stamping nahi karni.
        if (strtoupper((string) $document->document_type_id) === 'SOP') {
            abort(404);
        }

        $documentContent = DocumentContent::where('document_id', $id)->first();

        $requestedFile = $request->query('file');

        if (!$requestedFile) {
            abort(404, 'Attachment not specified.');
        }

        $sourcePath = $this->resolveUploadedAttachmentPath($requestedFile);

        if (!$sourcePath || !is_file($sourcePath)) {
            abort(404, 'Attachment file not found.');
        }

        /*
        |--------------------------------------------------------------------------
        | Security: verify file belongs to this document
        |--------------------------------------------------------------------------
        */
        $allowedPaths = $this->getNonSopDocumentPdfPaths(
            $document,
            $documentContent
        );

        if (!in_array($sourcePath, $allowedPaths, true)) {
            abort(403, 'This attachment does not belong to this document.');
        }

        $batchNo = trim((string) $document->attBatchNo);

        // Batch No. blank ho to original PDF hi preview kar do.
        if ($batchNo === '') {
            return response()->file($sourcePath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' .
                    basename($sourcePath) . '"',
            ]);
        }

        $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));

        // Abhi PDF attachments process honge.
        if ($extension !== 'pdf') {
            abort(415, 'Batch No. preview currently supports PDF attachments only.');
        }

        $pdf = new Fpdi();

        try {
            $pageCount = $pdf->setSourceFile($sourcePath);

            // OCR se har page par Batch No. field ki position detect karo.
            $batchPositions = $this->extractBatchNoPositions($sourcePath);

            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {

                $templateId = $pdf->importPage($pageNo);
                $pageSize = $pdf->getTemplateSize($templateId);

                $pdf->AddPage(
                    $pageSize['orientation'],
                    [$pageSize['width'], $pageSize['height']]
                );

                $pdf->useTemplate($templateId);

                // Sirf wahi page stamp hoga jahan Batch No. label detect hua.
                if (!empty($batchPositions[$pageNo])) {
                    $this->stampBatchNo(
                        $pdf,
                        $batchPositions[$pageNo],
                        $batchNo,
                        $pageSize['width'],
                        $pageSize['height']
                    );
                }
            }

            $output = $pdf->Output('S');

            return response($output, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="batch-preview.pdf"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);

        } catch (\Throwable $e) {

            \Log::error('Batch No attachment preview failed', [
                'document_id' => $id,
                'file' => $sourcePath,
                'error' => $e->getMessage(),
            ]);

            abort(500, 'Unable to generate attachment preview.');
        }
    }

    public function annexureviewPdf($id)
    {
       
    
        set_time_limit(300);
        ini_set('memory_limit', '1024M');

        try {

            // ==========================================
            // GET DOCUMENT
            // ==========================================
            $document = Document::find($id);

            if (!$document) {
                return redirect()->back()->withErrors([
                    'error' => 'Document not found'
                ]);
            }

            // ==========================================
            // DOCUMENT DATA
            // ==========================================
            $data = $document;

            $departmentId = $document->department_id;

            if (!$departmentId) {
                return redirect()->back()->withErrors([
                    'error' => 'Department ID not associated with this document'
                ]);
            }

            // ==========================================
            // GET DEPARTMENT
            // ==========================================
            $department = Department::find($departmentId);

            $data->department = $department;
            $data['department_name'] = $department ? $department->name : '';

            // ==========================================
            // REVISION NUMBER
            // ==========================================
            if ($document->revised == 'Yes') {

                $latestRevision = Document::where('revised_doc', $document->id)->max('minor');

                $revisionNumber = $latestRevision ? (int) $latestRevision + 1 : 1;

                $revisionNumber = str_pad($revisionNumber, 2, '0', STR_PAD_LEFT);

            } else {
                $revisionNumber = '00';
            }

            // ==========================================
            // CURRENT DOCUMENT ID
            // ==========================================
            $currentId = Document::where('department_id', $departmentId)->orderBy('id')->pluck('id')->search($id);

            $currentId = $currentId !== false ? $currentId + 1 : null;

            // ==========================================
            // ORIGINATOR
            // ==========================================
            $originatorUser = User::find($document->originator_id);

            $data['originator'] = $originatorUser->name ?? null;
            $data['originator_email'] = $originatorUser->email ?? null;

            // ==========================================
            // DOCUMENT TYPE
            // ==========================================
            $docType = DocumentType::find($document->document_type_id);

            $data['document_type_name'] = $docType->name ?? null;
            $data['document_type_code'] = $docType->typecode ?? null;

            // ==========================================
            // DIVISION & YEAR
            // ==========================================
            $data['document_division'] = Division::where('id', $data->division_id)->value('name');

            $data['year'] = Carbon::parse($data->created_at)->format('Y');

            // ==========================================
            // GET DOCUMENT CONTENT
            // ==========================================
            $documentContent = DocumentContent::where('document_id', $id)->first();

            $data['document_content'] = $documentContent;

            // ==========================================
            // GET ANNEXURES
            // ==========================================
            $annexures = [];

            if ($documentContent && !empty($documentContent->annexuredata)) {

                $unserializedAnnexures = @unserialize($documentContent->annexuredata);

                if (is_array($unserializedAnnexures)) {
                    $annexures = $unserializedAnnexures;
                }
            }

            // ==========================================
            // REMOVE EMPTY ANNEXURES
            // ==========================================
            $validAnnexures = [];

            foreach ($annexures as $index => $annexure) {

                if ($this->annexureIsEmpty($annexure)) {
                    continue;
                }

                $validAnnexures[] = [
                    'index'   => $index,       // original slot (0-29)
                    'content' => $annexure,
                ];
            }

            // ==========================================
            // DOCUMENT NUMBER DETAILS
            // ==========================================
            $mainDocumentNumber = $document->document_number ?? '';

            $parts = explode('/', $mainDocumentNumber);
            $departmentCode = $parts[1] ?? '';

            $numberRevision = explode('-', $parts[2] ?? '');

            $documentSequence = $numberRevision[0] ?? '';

            $revision = $numberRevision[1] ?? '00';

            // ==========================================
            // BUILD VALID ANNEXURE DATA
            // ==========================================
            $annexureRevisions = $this->getAnnexureRevisionMap($document);

            $checkAnnexures = [];

            foreach ($validAnnexures as $key => $item) {

                $annexureNo = $key + 1;   // F1, F2... continuous

                $annexureRevision = str_pad(
                    $annexureRevisions[$item['index']] ?? 0, 2, '0', STR_PAD_LEFT);

                $annexureDocumentNumber = $departmentCode . '/' . $documentSequence . '/F' . $annexureNo . '-' . $annexureRevision;

                $checkAnnexures[] = [
                    'annexure_no'              => $annexureNo,
                    'annexure_document_number' => $annexureDocumentNumber,
                    // pasted/bulk HTML ko pehle hi saaf karke chhota kar diya
                    'content'                  => \App\Helpers\ProcedureHtml::clean($item['content']),
                ];
            }

            // ==========================================
            // TIME & TEMP FILES
            // ==========================================
            $time = Carbon::now();

            $tempFiles = [];

            // ==========================================
            // CASE 1: NO ANNEXURE
            // ==========================================
            if (empty($checkAnnexures)) {

                $tempFiles[] = $this->buildAnnexurePdfFile(
                    [
                        'data' => $data,
                        'time' => $time,
                        'document' => $document,

                        'annexure' => null,
                        'annexureNo' => null,
                        'annexureDocumentNumber' => null,

                        'currentId' => $currentId,
                        'revisionNumber' => $revisionNumber,

                        'noDataFound' => true,
                    ],
                    $data,
                    9
                );

            } else {

                // ==========================================
                // CASE 2: VALID ANNEXURES FOUND
                // ==========================================
                foreach ($checkAnnexures as $annexureData) {

                    $tempFiles[] = $this->buildAnnexurePdfFile(
                        [
                            'data' => $data,
                            'time' => $time,
                            'document' => $document,

                            'annexure' => $annexureData['content'],
                            'annexureNo' => $annexureData['annexure_no'],
                            'annexureDocumentNumber' => $annexureData['annexure_document_number'],

                            'currentId' => $currentId,
                            'revisionNumber' => $revisionNumber,

                            'noDataFound' => false,
                        ],
                        $data,
                        9
                    );
                }
            }

            // ==========================================
            // MERGE ALL GENERATED ANNEXURE PDFs
            // ==========================================
            $mergedPdf = new \setasign\Fpdi\Fpdi();

            foreach ($tempFiles as $file) {

                $pageCount = $mergedPdf->setSourceFile($file);

                for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {

                    $template = $mergedPdf->importPage($pageNo);

                    $size = $mergedPdf->getTemplateSize($template);

                    $mergedPdf->AddPage(
                        $size['orientation'],
                        [$size['width'], $size['height']]
                    );

                    $mergedPdf->useTemplate($template);
                }
            }

            // ==========================================
            // APPEND EXISTING ATTACHED PDFs
            // ==========================================
            if (!empty($data->documents)) {

                $pdfArray = explode(',', $data->documents);

                foreach ($pdfArray as $pdfFile) {

                    $existingPdfPath = public_path('upload/PDF/' . trim($pdfFile));

                    if (!file_exists($existingPdfPath)) {
                        continue;
                    }

                    try {

                        $pageCount = $mergedPdf->setSourceFile($existingPdfPath);

                        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {

                            $template = $mergedPdf->importPage($pageNo);

                            $size = $mergedPdf->getTemplateSize($template);

                            $mergedPdf->AddPage(
                                $size['orientation'],
                                [$size['width'], $size['height']]
                            );

                            $mergedPdf->useTemplate($template);
                        }

                    } catch (\Exception $e) {
                        // Invalid / unsupported PDF ho to skip
                        continue;
                    }
                }
            }

            // ==========================================
            // OUTPUT PDF
            // ==========================================
            $pdfContent = $mergedPdf->Output('S');

            // ==========================================
            // DELETE TEMP FILES
            // ==========================================
            foreach ($tempFiles as $file) {

                if (file_exists($file)) {
                    unlink($file);
                }
            }

            // ==========================================
            // RETURN PDF
            // ==========================================
            return response($pdfContent)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="Annexures.pdf"');

        } catch (\Throwable $e) {

            \Log::error(
                'Annexure PDF Error: ' . $e->getMessage(),
                [
                    'document_id' => $id,
                    'line' => $e->getLine(),
                    'file' => $e->getFile(),
                ]
            );

            return redirect()
                ->back()
                ->withErrors([
                    'error' => 'Unable to generate Annexure PDF. Please try again.'
                ]);
        }
    }

    private function getLogoBase64(): string
    {
        $cached = \Cache::get('pdf_logo_base64');
        if ($cached) {
            return $cached;
        }

        $logo = '';

        // Pehle local file try karo
        $localPath = public_path('user/images/agio-removebg-preview.png');

        if (file_exists($localPath)) {
            $logo = file_get_contents($localPath);
        } else {
            // Local nahi mili to remote se sirf ek baar (5 sec timeout)
            $ctx = stream_context_create([
                'http' => ['timeout' => 5],
                'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
            ]);

            $logo = @file_get_contents(
                'https://agio.mydemosoftware.com/user/images/agio-removebg-preview.png',
                false,
                $ctx
            );
        }

        if (!$logo) {
            return '';
        }

        $base64 = 'data:image/png;base64,' . base64_encode($logo);

        \Cache::put('pdf_logo_base64', $base64, now()->addDay());

        return $base64;
    }

    /**
     * Ek annexure ka PDF banata hai (watermark + page number ke saath)
     * aur temp file ka path return karta hai.
     */
    private function buildAnnexurePdfFile(array $viewData, $data, int $pageNumberFontSize = 10): string
    {
        $viewData['logoSrc'] = $this->getLogoBase64();

    
        $viewData['watermarkText'] = strtoupper(
            Helpers::getDocStatusByStage(
                    $data->stage,
                    $data->training_required
                )
            );
    
        $annexurePdf = PDF::loadView('frontend.documents.annexure-pdf', $viewData);

        $annexurePdf->setPaper('A4');

        $annexurePdf->setOptions([
            'defaultFont' => 'sans-serif',
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => false,   // remote download band (slow karta tha)
            'isPhpEnabled' => false,
        ]);

        $annexurePdf->render();

        // ==========================================
        // GET DOMPDF CANVAS
        // ==========================================
        $dompdf = $annexurePdf->getDomPDF();
        $canvas = $dompdf->getCanvas();

        $canvas->set_default_view('FitB');

        $width = $canvas->get_width();
        $height = $canvas->get_height();

        // ==========================================
        // WATERMARK
        // ==========================================
      

        $width  = $canvas->get_width();
        $height = $canvas->get_height();

        // ==========================================
        // WATERMARK TEXT + FONT (same as viewPdf)
        // ==========================================
        $watermarkText = strtoupper(
            Helpers::getDocStatusByStage(
                $data->stage,
                $data->training_required
            )
        );

        $fontMetrics   = $dompdf->getFontMetrics();
        $watermarkFont = $fontMetrics->get_font('sans-serif', 'normal');
        $watermarkSize = 25;

        $watermarkTextWidth = $fontMetrics->getTextWidth(
            $watermarkText,
            $watermarkFont,
            $watermarkSize
        );

        $watermarkX = ($width - $watermarkTextWidth) / 2;
        $watermarkY = ($height / 2) + 50;

        // ==========================================
        // WATERMARK + PAGE NUMBER (single script)
        // ==========================================
        $canvas->page_script(
            function ($pageNumber, $pageCount, $canvas, $fontMetrics) use (
                $watermarkText,
                $watermarkFont,
                $watermarkSize,
                $watermarkX,
                $watermarkY,
                $pageNumberFontSize
            ) {
                // ---- Watermark (transparent black, viewPdf jaisa) ----
                $canvas->set_opacity(0.2, 'Multiply');

                $canvas->text(
                    $watermarkX,
                    $watermarkY,
                    $watermarkText,
                    $watermarkFont,
                    $watermarkSize,
                    [0, 0, 0],
                    0.2,   // word spacing
                    6,     // char spacing
                    -25    // angle
                );

                // ---- Opacity reset, warna page number bhi faded ho jayega ----
                $canvas->set_opacity(1.0, 'Normal');

                // ---- Page number ----
                $font     = $fontMetrics->get_font('sans-serif', 'normal');
                $pageText = sprintf(' %02d of %02d', $pageNumber, $pageCount);

                $canvas->text(480, 788, $pageText, $font, $pageNumberFontSize, [0, 0, 0]);
            }
        );

        // ==========================================
        // SAVE TEMP PDF (dobara render nahi hoga)
        // ==========================================
        $filePath = tempnam(sys_get_temp_dir(), 'annex_') . '.pdf';

        file_put_contents($filePath, $dompdf->output());

        unset($annexurePdf, $dompdf, $canvas);
        gc_collect_cycles();

        return $filePath;
    }
   
    public function printPDF($id)
    {
        $request = request();

        if (!$request->document_request_id) {
            toastr()->error('Please select Request ID.');
            return redirect()->back();
        }

        if (!$request->issued_date) {
            toastr()->error('Issued Date is required.');
            return redirect()->back();
        }

        if (!$request->copy_type) {
            toastr()->error('Copy Type is required.');
            return redirect()->back();
        }

        $allowedCopyTypes = [
            'Controlled Copy',
            'Display Copy',
            'Uncontrolled Copy',
            'Reference Copy',
            'Obsoleted Copy',
            'Issued Copy',
        ];

        if (!in_array($request->copy_type, $allowedCopyTypes, true)) {
            toastr()->error('Invalid Copy Type selected.');
            return redirect()->back();
        }

        $copyType = $request->copy_type;

        /*
        |--------------------------------------------------------------------------
        | Find document
        |--------------------------------------------------------------------------
        */

        $document = Document::find($id);

        if (!$document) {
            toastr()->error('Document not found.');
            return redirect()->back();
        }

        $documentRequest = DocumentRequest::where('id', $request->document_request_id)->where('document_id', $document->id)->where('status', 'Request For Print')->first();

        if (!$documentRequest) {
            toastr()->error('Selected request is invalid, not completed or does not belong to this document.');

            return redirect()->back();
        }

        // ================= NEW: Page No. conditional validation =================
        $pageNo = null;

        $printSopType = $documentRequest->print_sop_type;

        if ($printSopType === 'single_page_print') {

            if (!$request->page_no) {
                toastr()->error('Please enter Page No.');
                return redirect()->back();
            }

            $pageNo = (int) $request->page_no;

            if ($pageNo < 1) {
                toastr()->error('Page No. must be at least 1.');
                return redirect()->back();
            }
        }

        $alreadyPrinted = PrintHistory::where('document_request_id', $documentRequest->id)->exists();

        if ($alreadyPrinted) {
            toastr()->error('This Request ID has already been used for printing.');

            return redirect()->back();
        }

        $formattedRequestId = $documentRequest->request_id ?? ('Request-' . str_pad($documentRequest->record, 3, '0', STR_PAD_LEFT ));

        $issuedCopies = (int) $documentRequest->number_of_copies;

        $printReason = $documentRequest->reason;

        $issuedDate = $request->issued_date;

        $issuedById = Auth::id();

        $issuedByName = Auth::user()->name;

        $issuanceTo = $documentRequest->request_to;

        $issuedToUser = User::find($issuanceTo);

        if (!$issuedToUser) {
            toastr()->error( 'Request To user is not available.');

            return redirect()->back();
        }

        $issuedToName = $issuedToUser->name;

        $issuedToDepartment = Department::where('id', $issuedToUser->departmentid)->value('name');

        if ($issuedCopies < 1) {
            toastr()->error('Number of issued copies must be at least 1.');

            return redirect()->back();
        }

        $roleIds = DB::table('user_roles')->where('user_id', Auth::id())->pluck('role_id')->filter()->map(function ($roleId) {
                return (int) $roleId;
            })->unique()->values()->toArray();

        if (empty($roleIds)) {
            toastr()->error('No role is assigned to your account.');
            return redirect()->back();
        }

        $controls = PrintControl::whereIn('role_id', $roleIds)->orderByDesc('id')->first();

        if (!$controls) {
            toastr()->error('There is no print control configured for your assigned roles.');
            return redirect()->back();
        }

        $limitResult = $this->checkDocumentPrintLimit($controls, Auth::id(), $document->id);

        if (!$limitResult['allowed']) {
            toastr()->error($limitResult['message']);

            return redirect()->back();
        }

        /*
        |--------------------------------------------------------------------------
        | Department documents and serial
        |--------------------------------------------------------------------------
        */

        $departmentId = $document->department_id;

        $sopTypeShort = $document->sop_type_short;

        if (!$departmentId) {
            toastr()->error('Department ID is not associated with this document.');

            return redirect()->back();
        }

        $documents = Document::where('department_id', $departmentId)->when(!empty($sopTypeShort),
                function ($query) use ($sopTypeShort) {
                    $query->where('sop_type_short', $sopTypeShort);
                }
            )->orderBy('id')->get();

        $currentId = 1;

        foreach ($documents as $key => $doc) {
            if ((int) $doc->id === (int) $document->id) {
                $currentId = $key + 1;
                break;
            }
        }

        $sopNumber = $document->document_number;

        set_time_limit(180);

        $data = Document::find($id);

        $data->department = Department::find($data->department_id);

        $data['originator'] = User::where('id', $data->originator_id)->value('name');

        $data['originator_email'] = User::where('id', $data->originator_id)->value('email');

        $documentContent = DocumentContent::where('document_id', $id)->first();

        $data['document_content'] = $documentContent;

        $data['document_type_name'] = DocumentType::where('id', $data->document_type_id)->value('name');

        $data['document_type_code'] = DocumentType::where('id', $data->document_type_id)->value('typecode');

        $data['document_division'] = Division::where('id', $data->division_id)->value('name');

        $data['year'] = Carbon::parse($data->created_at)->format('Y');

        $time = Carbon::now();

        $annexures = [];

        if ($documentContent && !empty($documentContent->annexuredata)) {
            $unserializedAnnexures = @unserialize($documentContent->annexuredata);

            if (is_array($unserializedAnnexures)) {
                $annexures = $unserializedAnnexures;
            }
        }

        if (empty($data->document_type_id)) {
            toastr()->error('Document type ID is missing.');

            return redirect()->back();
        }

        $viewName = match ($data->document_type_id) {
            'SOP' => 'frontend.documents.pdfpage',
            'BOM' => 'frontend.documents.bom-pdf',
            'FPS' => 'frontend.documents.finished-product-pdf',
            'IPS' => 'frontend.documents.inprocess_s-pdf',
            'CVS' => 'frontend.documents.cleaning_validation_s-pdf',
            'RMS' => 'frontend.documents.raw_ms-pdf',
            'PMS' => 'frontend.documents.package_ms-pdf',
            'PIAS' => 'frontend.documents.product_item-pdf',
            'MFPS' => 'frontend.documents.mfps-pdf',
            'MFPSTP' => 'frontend.documents.mfpstp-pdf',
            'FPSTP' => 'frontend.documents.finished-product-stp-pdf',
            'IPSTP' => 'frontend.documents.inprocess-stp-pdf',
            'CVSTP' => 'frontend.documents.cleaning-validation-stp-pdf',
            'RMSTP' => 'frontend.documents.raw_mstp-pdf',
            'BMR' => 'frontend.documents.bmr-pdf',
            'BPR' => 'frontend.documents.bpr-pdf',
            'SPEC' => 'frontend.documents.spec-pdf',
            'STP' => 'frontend.documents.stp-pdf',
            'TDS' => 'frontend.documents.tds-pdf',
            'GTP' => 'frontend.documents.gtp-pdf',
            default => 'frontend.documents.pdfpage',
        };

        $bladeGeneratedTypes = ['SOP','FPS','IPS','CVS','RMS','PMS','PIAS','MFPS','MFPSTP','FPSTP','IPSTP','CVSTP','RMSTP','SPEC','STP','TDS','GTP',];

        $sourceAttachmentPaths = [];

        if (!in_array($document->document_type_id, $bladeGeneratedTypes, true)) {
            $sourceAttachmentPaths = $this->getNonSopDocumentPdfPaths($document, $documentContent);

            if (empty($sourceAttachmentPaths)) {
                toastr()->error('No printable PDF or image attachment was found for this document.');

                return redirect()->back();
            }
        }

        $printHistory = new PrintHistory();

        $printHistory->document_id = $document->id;

        $printHistory->document_request_id = $documentRequest->id;

        $printHistory->request_id = $formattedRequestId;

        $printHistory->document_number = $document->document_number;

        $printHistory->user_id = $issuedById;

        $printHistory->issued_by = $issuedById;

        $printHistory->issued_by_name = $issuedByName;

        $printHistory->role_id = Auth::user()->role;

        $printHistory->date = Carbon::now()->format('d-m-Y');

        $printHistory->issued_date = Carbon::parse($issuedDate)->format('Y-m-d');

        $printHistory->issue_copies = $issuedCopies;

        $printHistory->issued_copies = $issuedCopies;

        $printHistory->total_issued_copies = $issuedCopies;

        $printHistory->document_printed_copies = $issuedCopies;

        $printHistory->copy_number_range = str_pad(1, 3, '0', STR_PAD_LEFT) . '-' . str_pad($issuedCopies, 3, '0', STR_PAD_LEFT);

        $printHistory->print_reason = $printReason;

        $printHistory->issued_reason = $printReason;

        $printHistory->issuance_to = $issuanceTo;

        $printHistory->issued_to_name = $issuedToName;

        $printHistory->department = $issuedToDepartment;

        $printHistory->issued_to_department = $issuedToDepartment;
        $printHistory->copy_type = $copyType;
        $printHistory->save();

        $this->closeDocumentRequestAfterIssue($documentRequest, 'Print');

        return $this->streamIssuedDocumentCopies(
            $viewName,
            [
                'data' => $data,
                'time' => $time,
                'document' => $document,
                'annexures' => $annexures,
                'currentId' => $currentId,
                'documents' => $documents,
                'sopNumber' => $sopNumber,

                'requestId' => $formattedRequestId,
                'issuedByName' => $issuedByName,
                'issuedById' => $issuedById,
                'issuedDate' => $issuedDate,
                'issuedToName' => $issuedToName,
                'issuedToDepartment' => $issuedToDepartment,
                'printReason' => $printReason,
                'totalIssuedCopies' => $issuedCopies,

                'IssuedCopies' => $issuedCopies,
                'IssueDate' => $issuedDate,
                'stampImpression' => $issuedToDepartment,

                'copyType' => $copyType,
                'printDate' => Carbon::now()->format('d-m-Y'),
                'formatNo' => 'CQA/001/F2-00',
                'attBatchNo'  => $document->attBatchNo ?? null,
            ],
            $issuedCopies,
            $document,
            $sourceAttachmentPaths,
            $pageNo
        );
    }

    public function printAnnexurePDF($id)
    {
    
        $roleIds = DB::table('user_roles')->where('user_id', Auth::id())->pluck('role_id')->filter()->map(function ($roleId) {
                return (int) $roleId;
            })->unique()->values()->toArray();

        if (empty($roleIds)) {
            toastr()->error('No role is assigned to your account.');
            return redirect()->back()->withInput();
        }

        $controls = PrintControl::whereIn('role_id', $roleIds)->orderByDesc('id')->first();
       
        if (!$controls) {
            toastr()->error(
                'There is no print control configured for your assigned roles.'
            );

            return redirect()->back()->withInput();
        }


        $department = Department::find(Auth::user()->departmentid);
        $document = Document::find($id);

        if ($document->revised == 'Yes') {
            $latestRevision = Document::where('revised_doc', $document->id)->max('minor');
            $revisionNumber = $latestRevision ? (int)$latestRevision + 1 : 1;
            $revisionNumber = str_pad($revisionNumber, 2, '0', STR_PAD_LEFT);
        } else {
            $revisionNumber = '00';
        }

        // department code wise number
        // $documents = Document::orderBy('department_id')->get();
        $departmentId = $document->department_id;

        if (!$departmentId) {
            return redirect()->back()->withErrors(['error' => 'Department ID not associated with this document']);
        }

        $documents = Document::where('department_id', $departmentId)->orderBy('id')->get();

        $counter = 0;
        foreach ($documents as $doc) {
            $counter++;
            $doc->currentId = $counter;

            if ($doc->id == $id) {
                $currentId = $doc->currentId;
            }
        }

        if ($controls) {
            set_time_limit(30);
            $document = Document::find($id);
            $data = Document::find($id);
            $data->department = Department::find($data->department_id);
            $data['originator'] = User::where('id', $data->originator_id)->value('name');
            $data['originator_email'] = User::where('id', $data->originator_id)->value('email');
            $data['document_content'] = DocumentContent::where('document_id', $id)->first();
            $data['document_type_name'] = DocumentType::where('id', $data->document_type_id)->value('name');
            $data['document_type_code'] = DocumentType::where('id', $data->document_type_id)->value('typecode');
            $data['document_division'] = Division::where('id', $data->division_id)->value('name');

            $data['year'] = Carbon::parse($data->created_at)->format('Y');
            // $document = Document::where('id', $id)->get();
            // $pdf = PDF::loadView('frontend.documents.pdfpage', compact('data'))->setOption(['dpi' => 150, 'defaultFont' => 'sans-serif']);
            $documentContent = DocumentContent::where('document_id', $id)->first();
            $annexures = [];
            if (!empty($documentContent->annexuredata)) {
                $annexures = unserialize($documentContent->annexuredata);
            }

            $pdf = App::make('dompdf.wrapper');
            $time = Carbon::now();
            $pdf = PDF::loadview('frontend.documents.annexure-pdf', compact('data', 'time', 'document','annexures','currentId','documents'))
                ->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'isPhpEnabled' => true,
                ]);
            $pdf->setPaper('A4');

            $pdf->render();
            $canvas = $pdf->getDomPDF()->getCanvas();
            $height = $canvas->get_height();
            $width = $canvas->get_width();

            $canvas->page_script('$pdf->set_opacity(0.2,"Multiply");');


            $watermarkText = strtoupper($data->status);
            $font = $pdf->getDomPDF()->getFontMetrics()->get_font("sans-serif", "bold");
            $fontSize = 25; // Adjust for bigger watermark
            $textWidth = $pdf->getDomPDF()->getFontMetrics()->getTextWidth($watermarkText, $font, $fontSize);
            
            $canvas->page_text(
                ($width - $textWidth) / 2, // X-axis: perfect center
                ($height / 2) + 50,  // Y-axis: moved 50px down
                $watermarkText,  
                $font,  
                $fontSize,  
                [0, 0, 0],  
                0.9,  
                6,
                -20  
            );

            if ($controls->daily != 0) {
                $user = PrintHistory::where('user_id', Auth::user()->id)->where('document_id', $id)->where('date', Carbon::now()->format('d-m-Y'))->count();
                if ($user + 1 <= $controls->daily) {
                    //Downlad History
                    $download = new PrintHistory;
                    $download->document_id = $id;
                    $download->user_id = Auth::user()->id;
                    $download->role_id = Auth::user()->role;
                    $download->date = Carbon::now()->format('d-m-Y');
                    $download->save();

                    // download PDF file with download method

                    return $pdf->stream('SOP' . $id . '.pdf');
                } else {
                    toastr()->error('You breach your daily print limit.');

                    return back();
                }
            } elseif ($controls->weekly != 0) {
                $weekDate = Carbon::now()->subDays(7)->format('d-m-Y');
                $user = PrintHistory::where('user_id', Auth::user()->id)->where('document_id', $id)->whereBetween('date', [$weekDate, Carbon::now()->format('d-m-Y')])->count();
                if ($user + 1 <= $controls->weekly) {
                    //Downlad History
                    $download = new PrintHistory;
                    $download->document_id = $id;
                    $download->user_id = Auth::user()->id;
                    $download->role_id = Auth::user()->role;
                    $download->date = Carbon::now()->format('d-m-Y');
                    $download->save();

                    // download PDF file with download method
                    return $pdf->stream('SOP' . $id . '.pdf');
                } else {
                    toastr()->error('You breach your weekly print limit.');

                    return back();
                }
            } elseif ($controls->monthly != 0) {
                $weekDate = Carbon::now()->subDays(30)->format('d-m-Y');
                $user = PrintHistory::where('user_id', Auth::user()->id)->where('document_id', $id)->whereBetween('date', [$weekDate, Carbon::now()->format('d-m-Y')])->count();
                if ($user + 1 <= $controls->monthly) {
                    //Downlad History
                    $download = new PrintHistory;
                    $download->document_id = $id;
                    $download->user_id = Auth::user()->id;
                    $download->role_id = Auth::user()->role;
                    $download->date = Carbon::now()->format('d-m-Y');
                    $download->save();

                    // download PDF file with download method

                    return $pdf->download('SOP' . $id . '.pdf');
                } else {
                    toastr()->error('You breach your monthly print limit.');

                    return back();
                }
            } elseif ($controls->quatarly != 0) {
                $weekDate = Carbon::now()->subDays(90)->format('d-m-Y');
                $user = PrintHistory::where('user_id', Auth::user()->id)->where('document_id', $id)->whereBetween('date', [$weekDate, Carbon::now()->format('d-m-Y')])->count();
                if ($user + 1 <= $controls->quatarly) {
                    //Downlad History
                    $download = new PrintHistory;
                    $download->document_id = $id;
                    $download->user_id = Auth::user()->id;
                    $download->role_id = Auth::user()->role;
                    $download->date = Carbon::now()->format('d-m-Y');
                    $download->save();

                    // download PDF file with download method

                    return $pdf->stream('SOP' . $id . '.pdf');
                } else {
                    toastr()->error('You breach your quaterly print limit.');

                    return back();
                }
            } elseif ($controls->yearly != 0) {
                $weekDate = Carbon::now()->subDays(365)->format('d-m-Y');
                $user = PrintHistory::where('user_id', Auth::user()->id)->where('document_id', $id)->whereBetween('date', [$weekDate, Carbon::now()->format('d-m-Y')])->count();
                if ($user + 1 <= $controls->yearly) {
                    //Downlad History
                    $download = new PrintHistory;
                    $download->document_id = $id;
                    $download->user_id = Auth::user()->id;
                    $download->role_id = Auth::user()->role;
                    $download->date = Carbon::now()->format('d-m-Y');
                    $download->save();

                    // download PDF file with download method

                    return $pdf->stream('SOP' . $id . '.pdf');
                } else {
                    toastr()->error('You breach your yearly print limit.');

                    return back();
                }
            } else {
                toastr()->error('There is no controls provide for your role.');

                return back();
            }
        } else {
            toastr()->error('There is no controls provide for your role.');

            return back();
        }
    }

    public function import(Request $request)
    {

        if ($request->hasFile('files')) {
            $uploadedFiles = $request->file('files');
            foreach ($uploadedFiles as $uploadedFile) {
                $extension = $uploadedFile->getClientOriginalExtension();
                if ($extension === 'pdf') {
                    // Process PDF file
                    $originalName = $uploadedFile->getClientOriginalName();
                    $destinationPath = public_path('upload/PDF');

                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0777, true);
                    }

                    // $file = $request->file('file');
                    $storedFileName = $uploadedFile->storeAs('upload/PDF', $originalName);

                    toastr()->success('PDF file uploaded successfully!');
                } elseif ($extension === 'csv' || $extension === 'xls' || $extension === 'xlsx') {
                    $import = new DocumentsImport();
                    Excel::import($import, $uploadedFile);

                    toastr()->success('CSV file imported successfully!');
                } else {
                    toastr()->error('Invalid file format. Only PDF and CSV files are allowed.');
                }
            }

            return back();
        }

        toastr()->error('No files uploaded!');

        return back();
    }    
   
    public function revision(Request $request, $id)
    {
        $document = Document::find($id);

        if (!$document) {
            toastr()->error('Document not found!');
            return redirect()->back();
        }

        if (empty($document->document_number)) {
            toastr()->error('Document number is missing.');
            return redirect()->back();
        }

        $baseDocumentNumber = !empty($document->base_document_number) ? $document->base_document_number : $this->extractBaseDocumentNumber($document->document_number);

        if (empty($baseDocumentNumber)) {
            toastr()->error('Base document number could not be generated.');
            return redirect()->back();
        }

      
        $revisionDocuments = Document::where(function ($query) use ($baseDocumentNumber, $document) {
                $query->where('base_document_number', $baseDocumentNumber)->orWhere('record', $document->record);
            })->get(['id', 'document_number', 'revised_doc',]);

        $highestRevisionNumber = $this->extractDocumentRevisionNumber($document->document_number);

        foreach ($revisionDocuments as $revisionDocument) {
            $documentNumberRevision = $this->extractDocumentRevisionNumber($revisionDocument->document_number);

            $savedRevisionNumber = (int) ($revisionDocument->revised_doc ?? 0);

            $highestRevisionNumber = max($highestRevisionNumber, $documentNumberRevision, $savedRevisionNumber);
        }

        $nextRevision = $highestRevisionNumber + 1;

        $requestedMajor = (int) ($document->major ?? 0);
        $requestedMinor = (int) ($document->minor ?? 0);

        if ($requestedMinor < 9) {
            $requestedMinor++;
        } else {
            $requestedMinor = 1;
            $requestedMajor++;
        }


        $document->revision = 'Yes';

        $document->revision_policy = $request->revision;

        $document->base_document_number = $baseDocumentNumber;

        $document->save();

        $newdoc = $document->replicate();

        $newdoc->document_number = $this->generateRevisedDocumentNumber($baseDocumentNumber, $nextRevision);

        $newdoc->base_document_number = $baseDocumentNumber;

        $newdoc->supersedes_no = $document->document_number;

        $newdoc->revised = 'Yes';
        $newdoc->revised_doc = $nextRevision;

        $newdoc->revision = 'No';
        $newdoc->revision_policy = null;

        $newdoc->major = $requestedMajor;
        $newdoc->minor = $requestedMinor;

        $newdoc->reason = $request->reason;
        $newdoc->trainer = $request->trainer;
        $newdoc->comments = $request->comment;

        $stageOneDocuments = ['SOP','FPS','IPS','CVS','RMS','PMS','PIAS','MFPS','MFPSTP','FPSTP','IPSTP','CVSTP','RMSTP','SPEC','STP','TDS','GTP'];

        if (in_array($newdoc->document_type_id, $stageOneDocuments)) {
            // Normal revision flow
            $newdoc->status = Stage::where('id', 1)->value('name');
            $newdoc->stage = 1;

        } else {
            // Non-stageOne document direct Effective hoga
            $newdoc->status = Stage::where('id', 11)->value('name');
            $newdoc->stage = 11;
        }

        $newdoc->save();

        if ($newdoc->revised === 'Yes' &&
            $newdoc->stage == 11 &&
            !empty($newdoc->supersedes_no)) {

            $oldDocument = Document::where(
                'document_number',
                $newdoc->supersedes_no
            )->where('id', '!=', $newdoc->id)->first();

            if ($oldDocument) {

                $oldDocument->stage = 12;
                $oldDocument->status = Stage::where('id', 12)->value('name');
                $oldDocument->save();
            }
        }

        $documentContents = DocumentContent::where('document_id', $document->id)->get();

        foreach ($documentContents as $documentContent) {
            $newDocumentContent = $documentContent->replicate();
            $newDocumentContent->document_id = $newdoc->id;
            $newDocumentContent->save();
        }

        $annexures = Annexure::where('document_id', $document->id)->get();

        foreach ($annexures as $annexure) {
            $newAnnexure = $annexure->replicate();
            $newAnnexure->document_id = $newdoc->id;
            $newAnnexure->save();
        }

        if (strtolower((string) $document->training_required) === 'yes') {
            $documentTrainings = DocumentTraining::where('document_id', $document->id)->get();

            foreach ($documentTrainings as $documentTraining) {
                $newTraining = $documentTraining->replicate();
                $newTraining->document_id = $newdoc->id;
                $newTraining->save();
            }
        }

        $distributionGrids = DocumentGridData::where('document_id', $document->id)->get();

        foreach ($distributionGrids as $distributionGrid) {
            $newDistributionGrid = $distributionGrid->replicate();
            $newDistributionGrid->document_id = $newdoc->id;
            $newDistributionGrid->save();
        }

        $documentGrids = DocumentGrid::where('document_type_id', $document->id)->get();

        foreach ($documentGrids as $documentGrid) {
            $newDocumentGrid = $documentGrid->replicate();
            $newDocumentGrid->document_type_id = $newdoc->id;
            $newDocumentGrid->save();
        }

        $tdsDocumentGrids = TDSDocumentGrid::where('tds_id', $document->id)->get();

        foreach ($tdsDocumentGrids as $tdsDocumentGrid) {
            $newTdsDocumentGrid = $tdsDocumentGrid->replicate();
            $newTdsDocumentGrid->tds_id = $newdoc->id;
            $newTdsDocumentGrid->save();
        }

        // DocumentService::update_document_numbers();

        toastr()->success('Document revised successfully. New Document No: ' . $newdoc->document_number . ' | Supersedes No: ' . $newdoc->supersedes_no);

        return redirect()->route('documents.edit', $newdoc->id);
    }

    public function printPDFAnx($id){

        $issue_copies = request('issue_copies');
        $print_reason = request('print_reason');

        if (intval($issue_copies) < 1){
            return "Cannot issue less than 1 copies! Requested $issue_copies no. of copies.";
        }

        $roles = Auth::user()->userRoles()->select('role_id')->distinct()->pluck('role_id')->toArray();
        $controls = PrintControl::whereIn('role_id', $roles)->first();

        if ($controls) {
            set_time_limit(30);
            $document = Document::find($id);
            $data = Document::find($id);
            $data->department = Department::find($data->department_id);
            $data['originator'] = User::where('id', $data->originator_id)->value('name');
            $data['originator_email'] = User::where('id', $data->originator_id)->value('email');
            $data['document_content'] = DocumentContent::where('document_id', $id)->first();
            $data['document_type_name'] = DocumentType::where('id', $data->document_type_id)->value('name');
            $data['document_type_code'] = DocumentType::where('id', $data->document_type_id)->value('typecode');
            $data['document_division'] = Division::where('id', $data->division_id)->value('name');
            $data['issue_copies'] = $issue_copies;


            $data['year'] = Carbon::parse($data->created_at)->format('Y');
          
            $pdf = App::make('dompdf.wrapper');
            $time = Carbon::now();

            $pdf = PDF::loadview('frontend.documents.pdfpage', compact('data', 'time', 'document', 'issue_copies', 'print_reason'))
                ->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'isPhpEnabled' => true,
                ]);

            $pdf->setPaper('A4');
            $pdf->render();
            $canvas = $pdf->getDomPDF()->getCanvas();
            $canvas2 = $pdf->getDomPDF()->getCanvas();
            $height = $canvas->get_height();
            $width = $canvas->get_width();


            $canvas2->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) use ($issue_copies, $canvas2) {

                $current_copy = round($pageNumber/$issue_copies) < 1 ? 1 : ceil($pageNumber/$issue_copies);
                $current_copy = $current_copy > $issue_copies ? $issue_copies : $current_copy;
                $text = "Issued Copy $current_copy of $issue_copies";
                $pageWidth = $canvas->get_width();
                $pageHeight = $canvas->get_height();
                $size = 10;
                $width = $fontMetrics->getTextWidth($text, null, $size);
                $canvas2->text($pageWidth - $width - 50, $pageHeight - 30, $text, null, $size);
            });

            $canvas->page_script('$pdf->set_opacity(0.2,"Multiply");');
        
            $watermarkText = strtoupper($data->status);
            $font = $pdf->getDomPDF()->getFontMetrics()->get_font("sans-serif", "bold");
            $fontSize = 25; // Adjust for bigger watermark
            $textWidth = $pdf->getDomPDF()->getFontMetrics()->getTextWidth($watermarkText, $font, $fontSize);
            
            $canvas->page_text(($width - $textWidth) / 2,
                ($height / 2) + 50, $watermarkText, $font, $fontSize, [0, 0, 0], 0.9, 6, -20);

            if ($controls->daily != 0) {
                $user = PrintHistory::where('user_id', Auth::user()->id)->where('document_id', $id)->where('date', Carbon::now()->format('d-m-Y'))->count();
                if ($user + 1 <= $controls->daily) {
                    //Downlad History
                    $download = new PrintHistory;
                    $download->document_id = $id;
                    $download->user_id = Auth::user()->id;
                    $download->role_id = Auth::user()->role;
                    $download->date = Carbon::now()->format('d-m-Y');
                    $download->print_reason = $print_reason;
                    $download->issue_copies = $issue_copies;
                    $download->save();

                    return $pdf->stream('SOP'.$id.'.pdf');
                } else {
                    toastr()->error('You breach your daily print limit.');

                    return back();
                }
            } elseif ($controls->weekly != 0) {
                $weekDate = Carbon::now()->subDays(7)->format('d-m-Y');
                $user = PrintHistory::where('user_id', Auth::user()->id)->where('document_id', $id)->whereBetween('date', [$weekDate, Carbon::now()->format('d-m-Y')])->count();
                if ($user + 1 <= $controls->weekly) {
                    //Downlad History
                    $download = new PrintHistory;
                    $download->document_id = $id;
                    $download->user_id = Auth::user()->id;
                    $download->role_id = Auth::user()->role;
                    $download->date = Carbon::now()->format('d-m-Y');
                    $download->print_reason = $print_reason;
                    $download->issue_copies = $issue_copies;
                    $download->save();

                    return $pdf->stream('SOP'.$id.'.pdf');
                } else {
                    toastr()->error('You breach your weekly print limit.');

                    return back();
                }
            } elseif ($controls->monthly != 0) {
                $weekDate = Carbon::now()->subDays(30)->format('d-m-Y');
                $user = PrintHistory::where('user_id', Auth::user()->id)->where('document_id', $id)->whereBetween('date', [$weekDate, Carbon::now()->format('d-m-Y')])->count();
                if ($user + 1 <= $controls->monthly) {
                    //Downlad History
                    $download = new PrintHistory;
                    $download->document_id = $id;
                    $download->user_id = Auth::user()->id;
                    $download->role_id = Auth::user()->role;
                    $download->date = Carbon::now()->format('d-m-Y');
                    $download->print_reason = $print_reason;
                    $download->issue_copies = $issue_copies;
                    $download->save();

                    return $pdf->stream('SOP'.$id.'.pdf');
                } else {
                    toastr()->error('You breach your monthly print limit.');

                    return back();
                }
            } elseif ($controls->quatarly != 0) {
                $weekDate = Carbon::now()->subDays(90)->format('d-m-Y');
                $user = PrintHistory::where('user_id', Auth::user()->id)->where('document_id', $id)->whereBetween('date', [$weekDate, Carbon::now()->format('d-m-Y')])->count();
                if ($user + 1 <= $controls->quatarly) {
                    //Downlad History
                    $download = new PrintHistory;
                    $download->document_id = $id;
                    $download->user_id = Auth::user()->id;
                    $download->role_id = Auth::user()->role;
                    $download->date = Carbon::now()->format('d-m-Y');
                    $download->print_reason = $print_reason;
                    $download->issue_copies = $issue_copies;
                    $download->save();

                    return $pdf->stream('SOP'.$id.'.pdf');
                } else {
                    toastr()->error('You breach your quaterly print limit.');

                    return back();
                }
            } elseif ($controls->yearly != 0) {
                $weekDate = Carbon::now()->subDays(365)->format('d-m-Y');
                $user = PrintHistory::where('user_id', Auth::user()->id)->where('document_id', $id)->whereBetween('date', [$weekDate, Carbon::now()->format('d-m-Y')])->count();
                if ($user + 1 <= $controls->yearly) {
                    //Downlad History
                    $download = new PrintHistory;
                    $download->document_id = $id;
                    $download->user_id = Auth::user()->id;
                    $download->role_id = Auth::user()->role;
                    $download->date = Carbon::now()->format('d-m-Y');
                    $download->print_reason = $print_reason;
                    $download->issue_copies = $issue_copies;
                    $download->save();

                    return $pdf->stream('SOP'.$id.'.pdf');
                } else {
                    toastr()->error('You breach your yearly print limit.');

                    return back();
                }
            } else {
                toastr()->error('There is no controls provide for your role.');

                return back();
            }
        } else {
            toastr()->error('There is no controls provide for your role.');

            return back();
        }
    }

    public function printAnnexure($documentId, $annexure_number)
    {
       
        try {
            $document = Document::findOrFail($documentId);
            
            if ( $document->doc_content && !empty($document->doc_content->annexuredata) )
            {
                $annexure_data = unserialize($document->doc_content->annexuredata);

                $annexure_data = $annexure_data[$annexure_number-1];

                $document = Document::find($documentId);
                $data = Document::find($documentId);
                $data->department = Department::find($data->department_id);
                $data['originator'] = User::where('id', $data->originator_id)->value('name');
                $data['originator_email'] = User::where('id', $data->originator_id)->value('email');
                $data['document_content'] = DocumentContent::where('document_id', $documentId)->first();
                $data['document_type_name'] = DocumentType::where('id', $data->document_type_id)->value('name');
                $data['document_type_code'] = DocumentType::where('id', $data->document_type_id)->value('typecode');
                $data['document_division'] = Division::where('id', $data->division_id)->value('name');
                $data['year'] = Carbon::parse($data->created_at)->format('Y');
                $pdf = App::make('dompdf.wrapper');
                $time = Carbon::now();
                $pdf = PDF::loadview('frontend.documents.reports.annexure_report', compact('data', 'time', 'document', 'annexure_number', 'annexure_data'))
                ->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'isPhpEnabled' => true,
                ]);
                $pdf->setPaper('A4');
                $pdf->render();
                $canvas = $pdf->getDomPDF()->getCanvas();
                $height = $canvas->get_height();
                $width = $canvas->get_width();

                $canvas->page_script('$pdf->set_opacity(0.1,"Multiply");');

                $canvas->page_text($width / 2.9, $height / 2, $data->status, null, 25, [0, 0, 0], 12, 6, -20);

                return $pdf->stream('SOP'.$documentId.'.pdf');

            } else {
                throw new \Exception('Annexure Data Not Found');
            }

        } catch(\Exception $e) {
            return $e->getMessage();
        }

    }

   
    private function generateDocumentNumber(
        $departmentId,
        $documentTypeId,
        $sopType,
        $sopTypeShort,
        $revised = 'No',
        $revisedDoc = null,
        $excludeDocumentId = null,
        $originalDocumentNumber = null   // revise ke time purana document number pass karo
    ) {
        $sopTypeShort   = strtoupper(trim($sopTypeShort ?? ''));
        $revisionNumber = $revised === 'Yes'
            ? str_pad((int) ($revisedDoc ?? 0), 2, '0', STR_PAD_LEFT)
            : '00';

        // ---------- REVISE: base number wahi rahega, sirf -XX change hoga ----------
        if ($revised === 'Yes' && !empty($originalDocumentNumber)) {
            // e.g. INPSTP/0002-00  => base: INPSTP/0002
            //      SOP/5/003-00    => base: SOP/5/003
            if (preg_match('/^(.+)-(\d+)$/', $originalDocumentNumber, $m)) {
                return "{$m[1]}-{$revisionNumber}";
            }
        }

        // ---------- NEW DOCUMENT ----------
        if ($sopTypeShort === 'SOP') {
            $prefix = "SOP/{$departmentId}/";
            $pad    = 3;
        } elseif (in_array($sopTypeShort, ['EOP', 'IOP'])) {
            $prefix = "{$departmentId}/{$sopTypeShort}/";
            $pad    = 3;
        } else {
            // DocumentType ka short code lo (INPSTP, RMS ...)
            $docType = DocumentType::find($documentTypeId);
            $code    = strtoupper(trim($docType->short_name ?? $documentTypeId)); // column ka naam apne hisab se badlo
            $prefix  = "{$code}/";
            $pad     = 4;
        }

        // Is prefix ke sabhi existing numbers nikalo
        $query = Document::where('document_number', 'like', $prefix . '%');

        if (!empty($excludeDocumentId)) {
            $query->where('id', '!=', $excludeDocumentId);
        }

        $maxSequence = 0;
        foreach ($query->pluck('document_number') as $number) {
            $rest = substr($number, strlen($prefix));
            if (preg_match('/^(\d+)-\d+$/', $rest, $m)) {
                $maxSequence = max($maxSequence, (int) $m[1]);
            }
        }

        $formattedId = str_pad($maxSequence + 1, $pad, '0', STR_PAD_LEFT);

        return "{$prefix}{$formattedId}-{$revisionNumber}";
    }

    private function checkDocumentDownloadLimit($controls, $userId, $documentId) {
        $query = DownloadHistory::where('user_id', $userId)->where('document_id', $documentId);

        if ((int) $controls->daily !== 0) {

            $count = (clone $query)->where('created_at', '>=', Carbon::now()->startOfDay())->count();

            if ($count + 1 > (int) $controls->daily) {
                return [
                    'allowed' => false,
                    'message' => 'You breached your daily download limit.',
                ];
            }

            return ['allowed' => true];
        }

        if ((int) $controls->weekly !== 0) {

            $count = (clone $query)->where('created_at', '>=', Carbon::now()->subDays(7))->count();

            if ($count + 1 > (int) $controls->weekly) {
                return ['allowed' => false, 'message' => 'You breached your weekly download limit.',
                ];
            }

            return ['allowed' => true];
        }

        if ((int) $controls->monthly !== 0) {

            $count = (clone $query)->where('created_at', '>=', Carbon::now()->subDays(30))->count();

            if ($count + 1 > (int) $controls->monthly) {
                return [
                    'allowed' => false,
                    'message' => 'You breached your monthly download limit.',
                ];
            }

            return ['allowed' => true];
        }

        if ((int) $controls->quatarly !== 0) {

            $count = (clone $query)->where('created_at', '>=', Carbon::now()->subDays(90))->count();

            if ($count + 1 > (int) $controls->quatarly) {
                return [
                    'allowed' => false,
                    'message' => 'You breached your quarterly download limit.',
                ];
            }

            return ['allowed' => true];
        }

        if ((int) $controls->yearly !== 0) {

            $count = (clone $query)->where('created_at', '>=', Carbon::now()->subDays(365))->count();

            if ($count + 1 > (int) $controls->yearly) {
                return [
                    'allowed' => false,
                    'message' => 'You breached your yearly download limit.',
                ];
            }

            return ['allowed' => true];
        }

        return [
            'allowed' => false,
            'message' => 'There is no download control configured for your role.',
        ];
    }

    private function sanitizePdfText($value): string
    {
        $value = (string) $value;

        $convertedValue = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $value);

        if ($convertedValue === false) {

            return preg_replace('/[^\x20-\x7E]/', '', $value);
        }

        return $convertedValue;
    }

    private function loadFpdiDependencies(): void
    {
        if (!class_exists('FPDF')) {
            require_once base_path('vendor/setasign/fpdf/fpdf.php');
        }

        if (!class_exists(\setasign\Fpdi\Fpdi::class)) {
            throw new \RuntimeException('FPDI class could not be loaded.');
        }
    }

    private function checkDocumentPrintLimit($controls, $userId, $documentId) {
        $query = PrintHistory::where('user_id', $userId)->where('document_id', $documentId);

        if ((int) $controls->daily !== 0) {

            $count = (clone $query)->where('created_at', '>=', Carbon::now()->startOfDay())->count();

            if ($count + 1 > (int) $controls->daily) {
                return [
                    'allowed' => false,
                    'message' => 'You breached your daily print limit.',
                ];
            }

            return ['allowed' => true];
        }

        if ((int) $controls->weekly !== 0) {

            $count = (clone $query)->where('created_at', '>=', Carbon::now()->subDays(7))->count();

            if ($count + 1 > (int) $controls->weekly) {
                return [
                    'allowed' => false,
                    'message' => 'You breached your weekly print limit.',
                ];
            }

            return ['allowed' => true];
        }

        if ((int) $controls->monthly !== 0) {

            $count = (clone $query)->where('created_at', '>=', Carbon::now()->subDays(30))->count();

            if ($count + 1 > (int) $controls->monthly) {
                return [
                    'allowed' => false,
                    'message' => 'You breached your monthly print limit.',
                ];
            }

            return ['allowed' => true];
        }

        if ((int) $controls->quatarly !== 0) {

            $count = (clone $query)->where('created_at', '>=', Carbon::now()->subDays(90))->count();

            if ($count + 1 > (int) $controls->quatarly) {
                return [
                    'allowed' => false,
                    'message' => 'You breached your quarterly print limit.',
                ];
            }

            return ['allowed' => true];
        }

        if ((int) $controls->yearly !== 0) {

            $count = (clone $query)->where('created_at', '>=', Carbon::now()->subDays(365))->count();

            if ($count + 1 > (int) $controls->yearly) {
                return [
                    'allowed' => false,
                    'message' => 'You breached your yearly print limit.',
                ];
            }

            return ['allowed' => true];
        }

        return [
            'allowed' => false,
            'message' => 'There is no print control configured for your role.',
        ];
    }


    private function streamIssuedDocumentCopies($viewName, array $viewData, int $totalCopies, $document, array $sourceAttachmentPaths = [], ?int $pageNo = null) {
        $temporaryFiles = [];

        try {
            if ($totalCopies < 1) {
                throw new \RuntimeException('Total copies must be at least 1.');
            }

            if (!class_exists('FPDF')) {
                $fpdfPath = base_path('vendor/setasign/fpdf/fpdf.php');

                if (!file_exists($fpdfPath)) {
                    throw new \RuntimeException('FPDF file not found at: ' . $fpdfPath);
                }

                require_once $fpdfPath;
            }

            if (!class_exists(\setasign\Fpdi\Fpdi::class)) {
                throw new \RuntimeException('FPDI class could not be loaded.');
            }

            $temporaryDirectory = storage_path('app/document-print-copies');

            if (!is_dir($temporaryDirectory)) {
                $directoryCreated = mkdir($temporaryDirectory, 0775, true);

                if (!$directoryCreated && !is_dir($temporaryDirectory)) {
                    throw new \RuntimeException('Unable to create temporary PDF directory.');
                }
            }

            $validSourcePdfPaths = [];

            foreach ($sourceAttachmentPaths as $sourceAttachmentPath) {
                if (!is_string($sourceAttachmentPath) || !file_exists($sourceAttachmentPath)) {
                    continue;
                }

                $extension = strtolower(pathinfo($sourceAttachmentPath, PATHINFO_EXTENSION));

                if ($extension === 'pdf') {
                    $realPath = realpath($sourceAttachmentPath) ?: $sourceAttachmentPath;

                    if (!in_array($realPath, $validSourcePdfPaths, true)) {
                        $validSourcePdfPaths[] = $realPath;
                    }
                    continue;
                }
                if (in_array($extension, ['doc', 'docx'], true)) {
                    $converted = $this->convertWordToPdf($sourceAttachmentPath, $temporaryDirectory);

                    if ($converted && file_exists($converted)) {
                        $temporaryFiles[] = $converted;
                        $validSourcePdfPaths[] = $converted;
                    }
                    continue;
                }

                if (!in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
                    continue;
                }

                $imageInformation = @getimagesize($sourceAttachmentPath);

                if (!$imageInformation) {
                    continue;
                }

                $imageWidthPixel = $imageInformation[0] ?? 0;
                $imageHeightPixel = $imageInformation[1] ?? 0;

                if ($imageWidthPixel < 1 || $imageHeightPixel < 1) {
                    continue;
                }

                $imagePdfPath = $temporaryDirectory . DIRECTORY_SEPARATOR . 'image-source-' . uniqid('', true) . '.pdf';

                $imagePdf = new \setasign\Fpdi\Fpdi();

                $orientation = $imageWidthPixel > $imageHeightPixel ? 'L' : 'P';
                $pageWidth = $orientation === 'L' ? 297 : 210;
                $pageHeight = $orientation === 'L' ? 210 : 297;

                $leftMargin = 8;
                $rightMargin = 8;
                $topMargin = 12;
                $bottomMargin = 12;

                $availableWidth = $pageWidth - $leftMargin - $rightMargin;
                $availableHeight = $pageHeight - $topMargin - $bottomMargin;

                $imageRatio = $imageWidthPixel / $imageHeightPixel;
                $availableRatio = $availableWidth / $availableHeight;

                if ($imageRatio > $availableRatio) {
                    $renderWidth = $availableWidth;
                    $renderHeight = $renderWidth / $imageRatio;
                } else {
                    $renderHeight = $availableHeight;
                    $renderWidth = $renderHeight * $imageRatio;
                }

                $imageX = ($pageWidth - $renderWidth) / 2;
                $imageY = $topMargin + (($availableHeight - $renderHeight) / 2);

                $imagePdf->SetAutoPageBreak(false);
                $imagePdf->AddPage($orientation, [$pageWidth, $pageHeight]);
                $imagePdf->Image($sourceAttachmentPath, $imageX, $imageY, $renderWidth, $renderHeight);
                $imagePdf->Output('F', $imagePdfPath);

                if (file_exists($imagePdfPath)) {
                    $temporaryFiles[] = $imagePdfPath;
                    $validSourcePdfPaths[] = $imagePdfPath;
                }
            }

            if (empty($validSourcePdfPaths)) {
                $sourcePdf = PDF::loadView($viewName, $viewData)->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'isPhpEnabled' => true,
                ]);

                $sourcePdf->setPaper('A4', 'portrait');
                $sourcePdf->render();

                // Note: DomPDF canvas watermark ko yahan se hata diya gaya hai
                // kyunki ab FPDI final loop mein Blade aur Attachments dono par ek jaisa watermark lagayega!

                $baseSourcePdf = $temporaryDirectory . DIRECTORY_SEPARATOR . 'print-source-' . $document->id . '-' . uniqid('', true) . '.pdf';

                $sourceOutput = $sourcePdf->output();

                if (empty($sourceOutput)) {
                    throw new \RuntimeException('Generated source PDF is empty.');
                }

                $writtenBytes = file_put_contents($baseSourcePdf, $sourceOutput);

                if ($writtenBytes === false) {
                    throw new \RuntimeException('Unable to save generated source PDF.');
                }

                $temporaryFiles[] = $baseSourcePdf;
                $validSourcePdfPaths[] = $baseSourcePdf;
            }

            if (empty($validSourcePdfPaths)) {
                throw new \RuntimeException('No printable PDF source could be prepared.');
            }

            // Build global page map
            // $pageMap = [];

            // foreach ($validSourcePdfPaths as $sourcePdfPath) {
            //     $probeFpdi = new \setasign\Fpdi\Fpdi();
            //     $pageCount = $probeFpdi->setSourceFile($sourcePdfPath);

            //     for ($localPage = 1; $localPage <= $pageCount; $localPage++) {
            //         $pageMap[] = ['path' => $sourcePdfPath, 'page' => $localPage];
            //     }
            // }

            $batchNo      = trim((string) ($viewData['attBatchNo'] ?? ''));
            $stampBatchNo = $batchNo !== '' && !empty($sourceAttachmentPaths);

            $pageMap = [];
            foreach ($validSourcePdfPaths as $sourcePdfPath) {
                $probeFpdi = new \setasign\Fpdi\Fpdi();
                $pageCount = $probeFpdi->setSourceFile($sourcePdfPath);

                $batchPositions = $stampBatchNo ? $this->extractBatchNoPositions($sourcePdfPath) : [];

                for ($localPage = 1; $localPage <= $pageCount; $localPage++) {
                    $pageMap[] = [
                        'path' => $sourcePdfPath,
                        'page' => $localPage,
                        'bn'   => $batchPositions[$localPage] ?? [],
                    ];
                }
            }

            \Log::info('BATCH DEBUG', [
                'batchNo'          => $batchNo,
                'stampBatchNo'     => $stampBatchNo,
                'sources'          => $validSourcePdfPaths,
                'pages_with_label' => collect($pageMap)->filter(fn ($p) => !empty($p['bn']))->pluck('page')->all(),
            ]);

            $totalSourcePages = count($pageMap);

            if ($totalSourcePages < 1) {
                throw new \RuntimeException('Source document has no printable pages.');
            }

            $selectedPages = $pageMap;

            if ($pageNo !== null) {
                if ($pageNo < 1 || $pageNo > $totalSourcePages) {
                    throw new \RuntimeException('Invalid Page No. This document has only ' . $totalSourcePages . ' page(s).');
                }
                $selectedPages = [$pageMap[$pageNo - 1]];
            }

            // Issuance information
            $requestId = $viewData['requestId'] ?? 'N/A';
            $issuedByName = $viewData['issuedByName'] ?? 'N/A';
            $issuedDate = $viewData['issuedDate'] ?? null;

            if (!empty($issuedDate)) {
                try {
                    $formattedIssuedDate = Carbon::parse($issuedDate)->format('d-m-Y');
                } catch (\Throwable $e) {
                    $formattedIssuedDate = (string) $issuedDate;
                }
            } else {
                $formattedIssuedDate = 'N/A';
            }

            // Copy Type / Watermark text
            $watermarkText = strtoupper(trim((string) ($viewData['copyType'] ?? '')));

            /*
            |--------------------------------------------------------------------------
            | Final print PDF (Using WatermarkFpdi)
            |--------------------------------------------------------------------------
            */
            $finalPdf = new WatermarkFpdi();
            $finalPdf->SetAutoPageBreak(false);

            $lastLoadedSourcePath = null;

            for ($copyNumber = 1; $copyNumber <= $totalCopies; $copyNumber++) {
                $formattedCopyNumber = str_pad($copyNumber, 3, '0', STR_PAD_LEFT);

                foreach ($selectedPages as $pageEntry) {
                    $sourcePdfPath = $pageEntry['path'];
                    $sourcePageNumber = $pageEntry['page'];

                    if ($lastLoadedSourcePath !== $sourcePdfPath) {
                        $finalPdf->setSourceFile($sourcePdfPath);
                        $lastLoadedSourcePath = $sourcePdfPath;
                    }

                    $templateId = $finalPdf->importPage($sourcePageNumber);
                    $pageSize = $finalPdf->getTemplateSize($templateId);

                    $pageWidth = $pageSize['width'];
                    $pageHeight = $pageSize['height'];
                    $orientation = $pageWidth > $pageHeight ? 'L' : 'P';

                    $finalPdf->AddPage($orientation, [$pageWidth, $pageHeight]);
                    $finalPdf->useTemplate($templateId, 0, 0, $pageWidth, $pageHeight);

                    if ($stampBatchNo && !empty($pageEntry['bn'])) {
                        $this->stampBatchNo($finalPdf, $pageEntry['bn'], $batchNo, $pageWidth, $pageHeight);
                    }
                    /*
                    |--------------------------------------------------------------------------
                    | WATERMARK (Applies to ALL pages: Blade & Attachments)
                    |--------------------------------------------------------------------------
                    */
                    if (!empty($watermarkText)) {
                        $finalPdf->SetFont('Arial', 'B', 30);
                        $finalPdf->SetTextColor(0, 0, 0); // Black text
                        $finalPdf->SetAlpha(0.18);       // 18-20% opacity (soft watermark)

                        $centerX = $pageWidth / 2;
                        $centerY = ($pageHeight / 2) + 15;
                        $textWidth = $finalPdf->GetStringWidth($watermarkText);

                        // Rotate diagonally (-25 degrees)
                        $finalPdf->Rotate(25, $centerX, $centerY);
                        $finalPdf->Text($centerX - ($textWidth / 2), $centerY, $watermarkText);
                        $finalPdf->Rotate(0);     // Reset rotation
                        $finalPdf->SetAlpha(1.0); // Reset alpha for solid header/footer
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Top header information
                    |--------------------------------------------------------------------------
                    */
                    $finalPdf->SetTextColor(0, 0, 0);
                    $finalPdf->SetDrawColor(80, 80, 80);
                    $finalPdf->SetLineWidth(0.15);

                    $leftMargin = 7;
                    $topY = 3.2;
                    $topLineY = 9;
                    $topTextHeight = 4;

                    $masterCopyReservedWidth = 47;
                    $usableTopWidth = $pageWidth - $leftMargin - $masterCopyReservedWidth;
                    $dateWidth = $usableTopWidth * 0.35;
                    $requestWidth = $usableTopWidth * 0.45;
                    $copyWidth = $usableTopWidth * 0.20;

                    $finalPdf->SetFont('Arial', 'B', 7);

                    $finalPdf->SetXY($leftMargin, $topY);
                    $finalPdf->Cell($dateWidth, $topTextHeight, 'Date: ' . $this->sanitizePdfText($formattedIssuedDate), 0, 0, 'L');

                    $finalPdf->SetXY($leftMargin + $dateWidth, $topY);
                    $finalPdf->Cell($requestWidth, $topTextHeight, 'Request No: ' . $this->sanitizePdfText($requestId), 0, 0, 'C');

                    $finalPdf->SetXY($leftMargin + $dateWidth + $requestWidth, $topY);
                    $finalPdf->Cell($copyWidth, $topTextHeight, 'Copy No.: ' . $formattedCopyNumber, 0, 0, 'R');

                    $firstSeparatorX = $leftMargin + $dateWidth;
                    $secondSeparatorX = $leftMargin + $dateWidth + $requestWidth;

                    $finalPdf->Line($firstSeparatorX, 3, $firstSeparatorX, $topLineY);
                    $finalPdf->Line($secondSeparatorX, 3, $secondSeparatorX, $topLineY);

                    /*
                    |--------------------------------------------------------------------------
                    | Bottom print information
                    |--------------------------------------------------------------------------
                    */
                    $bottomLineY = $pageHeight - 8;
                    $bottomTextY = $pageHeight - 4;
                    $bottomLeftMargin = 7;
                    $bottomRightMargin = 7;

                    $finalPdf->Line($bottomLeftMargin, $bottomLineY, $pageWidth - $bottomRightMargin, $bottomLineY);
                    $finalPdf->SetFont('Arial', 'B', 7);

                    $disclaimerText = 'Document printed from master electronically & signature is not required.';
                    $finalPdf->Text($bottomLeftMargin, $bottomTextY, $this->sanitizePdfText($disclaimerText));

                    $issuedByText = 'Issued By: ' . $this->sanitizePdfText($issuedByName);
                    $issuedByTextWidth = $finalPdf->GetStringWidth($issuedByText);
                    $issuedByX = $pageWidth - $bottomRightMargin - $issuedByTextWidth;

                    $finalPdf->Text($issuedByX, $bottomTextY, $issuedByText);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Output filename
            |--------------------------------------------------------------------------
            */
            $documentNumber = $document->document_number ?? ('document-' . $document->id);
            $safeDocumentNumber = preg_replace('/[^A-Za-z0-9\-_]/', '-', $documentNumber);
            $safeDocumentNumber = trim($safeDocumentNumber, '-');

            if (empty($safeDocumentNumber)) {
                $safeDocumentNumber = 'document-' . $document->id;
            }

            $fileName = $safeDocumentNumber . '-print-copies.pdf';

            $finalOutput = $finalPdf->Output('S');

            if (empty($finalOutput)) {
                throw new \RuntimeException('Final print PDF output is empty.');
            }

            // Cleanup
            foreach ($temporaryFiles as $temporaryFile) {
                if (file_exists($temporaryFile)) {
                    @unlink($temporaryFile);
                }
            }

            return response($finalOutput, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $fileName . '"',
                'Content-Length' => strlen($finalOutput),
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);

        } catch (\Throwable $e) {
            foreach ($temporaryFiles as $temporaryFile) {
                if (file_exists($temporaryFile)) {
                    @unlink($temporaryFile);
                }
            }

            \Log::error('Document print PDF generation failed', [
                'document_id' => $document->id ?? null,
                'document_number' => $document->document_number ?? null,
                'source_attachment_paths' => $sourceAttachmentPaths,
                'total_copies' => $totalCopies,
                'page_no' => $pageNo,
                'view_name' => $viewName,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'error_trace' => $e->getTraceAsString(),
            ]);

            toastr()->error('Unable to generate print copies: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    private function convertWordToPdf(string $wordPath, string $tmpDir): ?string
    {
        $ext      = strtolower(pathinfo($wordPath, PATHINFO_EXTENSION));
        $baseName = 'word-source-' . uniqid('', true);
        $copy     = $tmpDir . DIRECTORY_SEPARATOR . $baseName . '.' . $ext;

        if (!@copy($wordPath, $copy)) {
            return null;
        }

        $binary = env('SOFFICE_PATH', 'soffice');

        // LibreOffice ko writable HOME chahiye, warna web user pe fail hota hai
        $cmd = 'HOME=' . escapeshellarg($tmpDir) . ' ' . escapeshellarg($binary)
            . ' --headless --convert-to pdf --outdir ' . escapeshellarg($tmpDir)
            . ' ' . escapeshellarg($copy) . ' 2>&1';

        exec($cmd, $out, $code);
        @unlink($copy);

        $pdf = $tmpDir . DIRECTORY_SEPARATOR . $baseName . '.pdf';

        if ($code !== 0 || !file_exists($pdf)) {
            \Log::warning('Word to PDF conversion failed', ['file' => $wordPath, 'out' => $out]);
            return null;
        }

        return $pdf;
    }

    private bool $batchToolFailed = false;

    private array $batchOcrPageSizes = [];

    private function extractBatchNoPositions(
        string $pdfPath
    ): array {

        $key = 'batchpos:v7:' . md5_file($pdfPath);

        $cached = Cache::get($key);

        if (is_array($cached)) {
            return $cached;
        }

        $this->batchToolFailed = false;
        $this->batchOcrPageSizes = [];

        $result = [];

        $sourcePdf = new \setasign\Fpdi\Fpdi();

        $pageCount = $sourcePdf->setSourceFile($pdfPath);

        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {

            $words = $this->ocrPageWords(
                $pdfPath,
                $pageNo
            );

            if (
                empty($words) ||
                empty($this->batchOcrPageSizes[$pageNo])
            ) {
                continue;
            }

            $pageW = $this->batchOcrPageSizes[$pageNo]['w'];
            $pageH = $this->batchOcrPageSizes[$pageNo]['h'];

            $items = $this->findBatchLabels(
                $words,
                $pageW
            );

            /*
            |--------------------------------------------------------------------------
            | Avoid previous product Batch No. fields
            |--------------------------------------------------------------------------
            */

            $items = array_values(array_filter(
                $items,
                function ($item) use ($pageNo, $pageH) {

                    // First page par Batch No. body mein bhi ho sakta hai.
                    if ($pageNo === 1) {
                        return true;
                    }

                    // Remaining pages par header field ko priority.
                    return $item['y1'] <= ($pageH * 0.22);
                }
            ));

            \Log::info('BATCH POSITION DETECTION V5', [
                'pdf' => basename($pdfPath),
                'page' => $pageNo,
                'ocr_width' => $pageW,
                'ocr_height' => $pageH,
                'word_count' => count($words),
                'detected_positions' => $items,
            ]);

            if (!empty($items)) {

                $result[$pageNo] = [
                    'w' => $pageW,
                    'h' => $pageH,
                    'items' => $items,
                ];

            } else {

                \Log::warning('Batch No label not detected', [
                    'pdf' => basename($pdfPath),
                    'page' => $pageNo,
                ]);
            }
        }

        if (!$this->batchToolFailed) {

            Cache::put(
                $key,
                $result,
                now()->addDays(30)
            );
        }

        return $result;
    }

    private function extractPdfWords(string $pdfPath): array
    {
        $htmlPath = tempnam(sys_get_temp_dir(), 'bbox_') . '.html';

        exec(
            escapeshellarg(env('PDFTOTEXT_PATH', 'pdftotext')) . ' -bbox '
            . escapeshellarg($pdfPath) . ' ' . escapeshellarg($htmlPath) . ' 2>&1',
            $o,
            $code
        );

        if ($code !== 0 || !file_exists($htmlPath)) {
            $this->batchToolFailed = true;
            \Log::warning('pdftotext failed', ['path' => $pdfPath, 'out' => $o]);
            @unlink($htmlPath);
            return [];
        }

        $html = file_get_contents($htmlPath);
        @unlink($htmlPath);

        preg_match_all('/<page width="([\d.]+)" height="([\d.]+)">(.*?)<\/page>/s', $html, $pages, PREG_SET_ORDER);

        $out = [];

        foreach ($pages as $idx => $p) {
            $pageNo = $idx + 1;
            $w = (float) $p[1];
            $h = (float) $p[2];

            preg_match_all(
                '/<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="([\d.]+)">(.*?)<\/word>/s',
                $p[3],
                $m,
                PREG_SET_ORDER
            );

            $words = array_map(fn ($x) => [
                'x1' => (float) $x[1], 'y1' => (float) $x[2],
                'x2' => (float) $x[3], 'y2' => (float) $x[4],
                't'  => trim(html_entity_decode($x[5], ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            ], $m);

            // Text layer nahi (ya bahut kam) => scanned page, OCR chalao
            if (count($words) < 8) {
                $words = $this->ocrPageWords($pdfPath, $pageNo);
            }

            $out[$pageNo] = ['w' => $w, 'h' => $h, 'words' => $words];
        }

        return $out;
    }

    private function ocrPageWords(
        string $pdfPath,
        int $pageNo,
        int $dpi = 200
    ): array {

        $base = tempnam(sys_get_temp_dir(), 'ocr_');

        @unlink($base);

        $png = $base . '.png';

        try {

            exec(
                escapeshellarg(env('PDFTOPPM_PATH', 'pdftoppm'))
                . " -cropbox -r {$dpi}"
                . " -f {$pageNo} -l {$pageNo}"
                . " -png -singlefile "
                . escapeshellarg($pdfPath)
                . ' '
                . escapeshellarg($base)
                . ' 2>&1',
                $o1,
                $c1
            );

            if ($c1 !== 0 || !is_file($png)) {

                $this->batchToolFailed = true;

                \Log::warning('pdftoppm failed', [
                    'page' => $pageNo,
                    'output' => $o1,
                ]);

                return [];
            }

            /*
            |--------------------------------------------------------------------------
            | Actual rendered image dimensions
            |--------------------------------------------------------------------------
            */

            $imageSize = getimagesize($png);

            if (!$imageSize) {
                $this->batchToolFailed = true;
                return [];
            }

            $k = 72 / $dpi;

            $this->batchOcrPageSizes[$pageNo] = [
                'w' => $imageSize[0] * $k,
                'h' => $imageSize[1] * $k,
            ];

            exec(
                escapeshellarg(env('TESSERACT_PATH', 'tesseract'))
                . ' '
                . escapeshellarg($png)
                . ' stdout -l eng --psm 11 tsv 2>&1',
                $tsv,
                $c2
            );

            if ($c2 !== 0) {

                $this->batchToolFailed = true;

                \Log::warning('tesseract failed', [
                    'page' => $pageNo,
                    'output' => $tsv,
                ]);

                return [];
            }

            $words = [];

            foreach ($tsv as $i => $line) {

                $c = explode("\t", $line);

                if (
                    count($c) < 12 ||
                    (int) $c[0] !== 5
                ) {
                    continue;
                }

                $text = trim($c[11]);

                if ($text === '' || (float) $c[10] < 0) {
                    continue;
                }

                $words[] = [
                    'x1' => (float) $c[6] * $k,
                    'y1' => (float) $c[7] * $k,
                    'x2' => ((float) $c[6] + (float) $c[8]) * $k,
                    'y2' => ((float) $c[7] + (float) $c[9]) * $k,
                    't'  => $text,
                ];
            }

            return $words;

        } finally {

            if (is_file($png)) {
                @unlink($png);
            }
        }
    }

    private function findBatchLabels(array $words, float $pageW): array
    {
        if (empty($words)) {
            return [];
        }

        // Reading order ko stable banao.
        usort($words, function ($a, $b) {
            $diff = $a['y1'] - $b['y1'];

            if (abs($diff) > 5) {
                return $diff <=> 0;
            }

            return $a['x1'] <=> $b['x1'];
        });

        // Words ko same horizontal line mein group karo.
        $rows = [];

        foreach ($words as $word) {
            $cy = ($word['y1'] + $word['y2']) / 2;
            $found = false;

            foreach ($rows as &$row) {
                if (abs($row['cy'] - $cy) <= 6) {
                    $row['words'][] = $word;
                    $row['cy'] = (
                        $row['cy'] * (count($row['words']) - 1) + $cy
                    ) / count($row['words']);

                    $found = true;
                    break;
                }
            }
            unset($row);

            if (!$found) {
                $rows[] = [
                    'cy' => $cy,
                    'words' => [$word],
                ];
            }
        }

        $items = [];

        foreach ($rows as $row) {
            $line = $row['words'];

            usort($line, fn ($a, $b) => $a['x1'] <=> $b['x1']);

            $count = count($line);

            for ($i = 0; $i < $count; $i++) {

                $first = preg_replace('/[^a-z]/i', '', $line[$i]['t']);
                $first = strtolower($first);

                // Batch / BatchNo / BatchNumber
                if (!in_array($first, ['batch', 'batchno', 'batchnumber'], true)) {
                    continue;
                }

                $labelEndX = $line[$i]['x2'];
                $labelStartY = $line[$i]['y1'];
                $labelEndY = $line[$i]['y2'];

                // Agar BatchNo ek hi OCR word mein mila.
                if ($first === 'batch') {
                    if (!isset($line[$i + 1])) {
                        continue;
                    }

                    $second = preg_replace('/[^a-z]/i', '', $line[$i + 1]['t']);
                    $second = strtolower($second);

                    if (!in_array($second, ['no', 'number'], true)) {
                        continue;
                    }

                    // Dono words same label ke paas hone chahiye.
                    if (abs($line[$i + 1]['x1'] - $line[$i]['x2']) > 35) {
                        continue;
                    }

                    $labelEndX = $line[$i + 1]['x2'];
                    $labelEndY = max($labelEndY, $line[$i + 1]['y2']);
                    $nextIndex = $i + 2;
                } else {
                    $nextIndex = $i + 1;
                }

                // Label ke right side ki blank space detect karo.
                $startX = $labelEndX + 4;
                $limitX = $pageW - 12;
                $whiteout = null;

                for ($j = $nextIndex; $j < $count; $j++) {
                    $next = $line[$j];

                    if ($next['x1'] <= $labelEndX) {
                        continue;
                    }

                    $gap = $next['x1'] - $labelEndX;

                    if ($gap > 12) {
                        // Agle text se pehle tak ki jagah.
                        $limitX = $next['x1'] - 2;
                    } else {
                        // Label ke baad koi text bahut paas hai.
                        // Us text ke upar Batch No nahi likhenge.
                        $limitX = $next['x1'] - 2;
                    }

                    // Dotted / underscore leader line ko whiteout karo.
                    if (!preg_match('/[\p{L}\p{N}]/u', $next['t'])) {
                        $whiteout = [$next['x1'], $next['x2']];
                        $limitX = $next['x2'];
                    }

                    break;
                }

                /*
                |--------------------------------------------------------------------------
                | Dynamic Batch No alignment
                |--------------------------------------------------------------------------
                */

                $labelStartX = $line[$i]['x1'];

                $alignedX = $this->detectBatchValueAlignment($words, $labelStartX, $labelEndX, $labelStartY, $limitX, $pageW, $whiteout);

                $startX = $alignedX;

                // Minimum available space validation.
                if (($limitX - $startX) < 15) {
                    continue;
                }

                $items[] = [
                    'x'        => $startX,
                    'x_limit'  => $limitX,
                    'y1'       => $labelStartY,
                    'y2'       => $labelEndY,
                    'whiteout' => $whiteout,
                ];
            }
        }

        return $items;
    }

    private function detectBatchValueAlignment(
        array $words,
        float $labelStartX,
        float $labelEndX,
        float $labelY,
        float $limitX,
        float $pageW,
        ?array $whiteout = null
    ): float {

        $defaultX = $labelEndX + 7;

        /*
        |--------------------------------------------------------------------------
        | CASE 1: Right side header Batch No.
        |--------------------------------------------------------------------------
        | Example: Aciclovir 50 Kg - Page 2 onwards
        */

        if ($labelStartX > ($pageW * 0.60)) {

            if (
                !empty($whiteout) &&
                $whiteout[0] >= $labelEndX &&
                $whiteout[0] <= ($labelEndX + 20)
            ) {
                return $whiteout[0] + 2;
            }

            return $defaultX;
        }

        /*
        |--------------------------------------------------------------------------
        | CASE 2: Left side table / section Batch No.
        |--------------------------------------------------------------------------
        | Match nearby values:
        | Aciclovir Cream BP
        | RUSSIA
        | 240 kg
        | 50 kg
        | PD-163
        */

        $candidates = [];

        foreach ($words as $word) {

            $text = trim($word['t'] ?? '');

            if ($text === '') {
                continue;
            }

            $wordX = (float) $word['x1'];
            $wordY = (float) $word['y1'];

            // Prefer nearby rows above Batch No.
            $distanceY = $labelY - $wordY;

            if ($distanceY < 5 || $distanceY > 65) {
                continue;
            }

            // Ignore words belonging to the label column.
            if ($wordX <= ($labelEndX + 4)) {
                continue;
            }

            // Ignore distant or unrelated columns.
            if ($wordX > ($labelEndX + 130)) {
                continue;
            }

            // Ensure value fits before next column.
            if ($wordX >= ($limitX - 15)) {
                continue;
            }

            // Ignore punctuation and dotted lines.
            if (!preg_match('/[a-z0-9]/i', $text)) {
                continue;
            }

            $normalized = strtolower(
                preg_replace('/[^a-z0-9]/i', '', $text)
            );

            // Ignore common unrelated labels.
            if (in_array($normalized, [
                'batch',
                'no',
                'number',
                'size',
                'market',
                'generic',
                'name',
                'std',
                'mfg',
                'lic',
                'date',
                'bmr',
                'supersedes',
                'effective',
                'page',
                'kg',
                'bp',
            ], true)) {
                continue;
            }

            $candidates[] = [
                'x' => $wordX,
                'y' => $wordY,
                'distance' => $distanceY,
                'text' => $text,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Group candidates by common X alignment
        |--------------------------------------------------------------------------
        */

        $groups = [];

        foreach ($candidates as $candidate) {

            $matched = false;

            foreach ($groups as &$group) {

                if (abs($group['x'] - $candidate['x']) <= 5) {

                    $group['items'][] = $candidate;

                    $group['x'] = array_sum(
                        array_column($group['items'], 'x')
                    ) / count($group['items']);

                    $matched = true;

                    break;
                }
            }

            unset($group);

            if (!$matched) {

                $groups[] = [
                    'x' => $candidate['x'],
                    'items' => [$candidate],
                ];
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Select the most consistent nearby value column
        |--------------------------------------------------------------------------
        */

        foreach ($groups as &$group) {

            $group['count'] = count($group['items']);

            $group['distance'] = min(
                array_column($group['items'], 'distance')
            );
        }

        unset($group);

        usort($groups, function ($a, $b) {

            if ($a['count'] !== $b['count']) {
                return $b['count'] <=> $a['count'];
            }

            if ($a['distance'] !== $b['distance']) {
                return $a['distance'] <=> $b['distance'];
            }

            return $a['x'] <=> $b['x'];
        });

        if (!empty($groups)) {

            $selectedX = $groups[0]['x'];

            \Log::info('BATCH VALUE COLUMN DETECTED', [
                'label_x' => $labelStartX,
                'label_end_x' => $labelEndX,
                'selected_x' => $selectedX,
                'matched_values' => $groups[0]['items'],
            ]);

            return $selectedX;
        }

        /*
        |--------------------------------------------------------------------------
        | CASE 3: Underline / dotted line
        |--------------------------------------------------------------------------
        */

        if (
            !empty($whiteout) &&
            $whiteout[0] >= $labelEndX &&
            $whiteout[0] < ($limitX - 15)
        ) {
            return $whiteout[0] + 2;
        }

        /*
        |--------------------------------------------------------------------------
        | Fallback
        |--------------------------------------------------------------------------
        */

        return $defaultX;
    }

    private function stampBatchNo(
        $pdf,
        array $pageInfo,
        string $batchNo,
        float $pageW,
        float $pageH
    ): void {

        if (
            empty($pageInfo['items']) ||
            empty($pageInfo['w']) ||
            empty($pageInfo['h'])
        ) {
            return;
        }

        $sx = $pageW / $pageInfo['w'];
        $sy = $pageH / $pageInfo['h'];

        $text = $this->sanitizePdfText($batchNo);

        $pdf->SetTextColor(0, 0, 0);

        foreach ($pageInfo['items'] as $it) {

            $x = $it['x'] * $sx;

            $labelHeight = $it['y2'] - $it['y1'];

            $y = (
                $it['y1'] + ($labelHeight * 0.95)
            ) * $sy;

            $availableWidth = (
                $it['x_limit'] - $it['x']
            ) * $sx;

            $availableWidth = min(
                $availableWidth,
                $pageW - $x - 2
            );

            if (
                $availableWidth <= 0 ||
                $x < 0 ||
                $y < 0 ||
                $x >= $pageW ||
                $y >= $pageH
            ) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Match existing document font size
            |--------------------------------------------------------------------------
            */

            $fontSize = max(
                8,
                min(11, $labelHeight * 1.15)
            );

            $pdf->SetFont('Arial', '', $fontSize);

            while (
                $fontSize > 7 &&
                $pdf->GetStringWidth($text) > $availableWidth
            ) {

                $fontSize -= 0.5;

                $pdf->SetFont(
                    'Arial',
                    '',
                    $fontSize
                );
            }

            if ($pdf->GetStringWidth($text) > $availableWidth) {

                \Log::warning('BATCH NO SPACE INSUFFICIENT', [
                    'page' => $pdf->PageNo(),
                    'available_width' => $availableWidth,
                ]);

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Print Batch No without modifying original PDF content
            |--------------------------------------------------------------------------
            */

            $pdf->Text($x, $y, $text);

            \Log::info('BATCH NO ALIGNED', [
                'page' => $pdf->PageNo(),
                'batch_no' => $batchNo,
                'x' => $x,
                'y' => $y,
                'font_size' => $fontSize,
                'available_width' => $availableWidth,
            ]);
        }
    }


    private function extractBaseDocumentNumber($documentNumber)
    {
        $documentNumber = trim((string) $documentNumber);

        if ($documentNumber === '') {
            return null;
        }

        return preg_replace(
            '/-\d{2,}$/',
            '',
            $documentNumber
        );
    }

    private function extractDocumentRevisionNumber($documentNumber)
    {
        $documentNumber = trim((string) $documentNumber);

        if (
            preg_match(
                '/-(\d{2,})$/',
                $documentNumber,
                $matches
            )
        ) {
            return (int) $matches[1];
        }

        return 0;
    }

    private function generateRevisedDocumentNumber($baseDocumentNumber, $revisionNumber)
    {
        return $baseDocumentNumber . '-' .
            str_pad($revisionNumber, 2, '0', STR_PAD_LEFT);
    }

    private function getDocumentPdfViewName($documentTypeId)
    {
        return match ($documentTypeId) {
            'SOP' => 'frontend.documents.pdfpage',
            'BOM' => 'frontend.documents.bom-pdf',
            'BMR' => 'frontend.documents.bmr-pdf',
            'BPR' => 'frontend.documents.bpr-pdf',

            'FPS' => 'frontend.documents.finished-product-pdf',
            'IPS' => 'frontend.documents.inprocess_s-pdf',
            'CVS' => 'frontend.documents.cleaning_validation_s-pdf',
            'RMS' => 'frontend.documents.raw_ms-pdf',
            'PMS' => 'frontend.documents.package_ms-pdf',
            'PIAS' => 'frontend.documents.product_item-pdf',
            'MFPS' => 'frontend.documents.mfps-pdf',
            'MFPSTP' => 'frontend.documents.mfpstp-pdf',
            'FPSTP' => 'frontend.documents.finished-product-stp-pdf',
            'IPSTP' => 'frontend.documents.inprocess-stp-pdf',
            'CVSTP' => 'frontend.documents.cleaning-validation-stp-pdf',
            'RMSTP' => 'frontend.documents.raw_mstp-pdf',
            'SPEC' => 'frontend.documents.spec-pdf',
            'STP' => 'frontend.documents.stp-pdf',
            'TDS' => 'frontend.documents.tds-pdf',
            'GTP' => 'frontend.documents.gtp-pdf',

            
            'QP'=>'frontend.documents.QualificationProtocol-pdf',
            'QR'=> 'frontend.documents.QualificationReport-pdf',
            'OA'=>'frontend.documents.other-attachment-pdf',
            'CASP'=>'frontend.documents.compress-air-system-protocol-pdf',
            'CASR'=>'frontend.documents.compress-air-systemR-pdf',     
         

            'STUDYPROTOCOL' => 'frontend.documents.protocol.study_protocol',
            'STUDY' => 'frontend.documents.reports.study_report',
            'EQUIPMENTHOLDREPORT' => 'frontend.documents.reports.equipment_hold_report',
            'TEMPMAPPING' => 'frontend.documents.reports.temperatur-mapping-report',
            'PROVALIDRE' => 'frontend.documents.reports.process-validation-report',
            'PROCUMREPORT' => 'frontend.documents.reports.procumreport',
            'REQULIFICATION' => 'frontend.documents.reports.requlification',
            'EQUIPMENTHOLDPROTOCOL' => 'frontend.documents.protocol.equipment_hold_protocol',
            'ANNEQUALPROTO' => 'frontend.documents.protocol.annexure_for_qualification_protocol',
            'ANNEQUALREPORT' => 'frontend.documents.reports.annexure_for_qualification_report',
            'AAEUSERREQUESPECI' => 'frontend.documents.reports.annexure_for_user_requirement_specification_report',
            'PROVALIPROTOCOL' => 'frontend.documents.protocol.provaliprotocol',
            'REQULIFICATIONPROTOCOL' => 'frontend.documents.protocol.requliprotocol',
            'REPORTFORMEDIAFILL' => 'frontend.documents.reports.reportformediafill',
            'PROTOCOLFORMEDIAFILL' => 'frontend.documents.protocol.protocolformediafill',
            'ANNACINQULIPROTOCOL' => 'frontend.documents.protocol.anacinquliprotocol',
            'ANNACOPERQULIPROTOCOL' => 'frontend.documents.protocol.anacoperaquliprotocol',
            'ANNACPERMQULIPROTOCOL' => 'frontend.documents.protocol.anacperquliprotocol',
            'PROVALIINTERRE' => 'frontend.documents.reports.process-interim-report',
            'PACKVALIREPORT' => 'frontend.documents.reports.pack-vali-report',
            'PACKVALIPROTOCOL' => 'frontend.documents.protocol.packvaliprotocol',
            'HOLDTIMESTUDYREPORT' => 'frontend.documents.reports.hold-time-study-report',
            'HOLDTIMESTUDYPROTOCOL' => 'frontend.documents.protocol.hold-time-study-protocol',
            'NGSR' => 'frontend.documents.reports.for-com-air-nitogen-report',
            'NGSP' => 'frontend.documents.protocol.for-com-air-nitogen-protocol',
            'STABILITYPROTOCOL' => 'frontend.documents.protocol.stability-protocol',
            'CLEAVALIPROTODOC' => 'frontend.documents.protocol.cleaning_validation_protocoldoc',
            'CLEAVALIREPORTDOC' => 'frontend.documents.reports.cleaning_validation_reportdoc',

            'ANNIGxPASSES' => 'frontend.documents.csv.anne_I_Gxp_assessment',
            'ANNIIRiskASSES' => 'frontend.documents.csv.ann_II_Initial_risk_assessment',
            'ANNIIIERESASSES' => 'frontend.documents.csv.ann_III_ERES_assessment',
            'ANNIVPlanASSES' => 'frontend.documents.csv.ann_IV_validation_plan',
            'ANNVUserReqSpe' => 'frontend.documents.csv.ann_V_user_req_spec',
            'ANNIXFunRiskASSES' => 'frontend.documents.csv.ann_IX_fun_risk_ass',
            'ANNVIFunReqSpe' => 'frontend.documents.csv.ann_VI_fun_req_spec',
            'ANNVIIFunSpe' => 'frontend.documents.csv.ann_VII_fun_spec',
            'ANNVIIITechSpe' => 'frontend.documents.csv.ann_VIII_tech_spec',
            'ANNXDesignSpe' => 'frontend.documents.csv.ann_X_Des_spec',
            'ANNXIConfiSpe' => 'frontend.documents.csv.ann_XI_confi_spec',
            'ANNXIIQualiProto' => 'frontend.documents.csv.ann_XII_Insta_InfrOperPerqualipro',
            'ANNXIIIUnitInTest' => 'frontend.documents.csv.ann_XIII_unit_Inte_test_scr',
            'ANNXIVDataMigPro' => 'frontend.documents.csv.ann_XIV_data_migr_pro',
            'ANNEXUREXIXSYSTEMRETIREMENT' => 'frontend.documents.csv.ann_XIX_sys_reti',
            'ANNEXUREXVIINSTALLATION' => 'frontend.documents.csv.ann_XVI_Insta_Infr_oper_perfquali',
            'ANNEXUREXVIIVALIDATION' => 'frontend.documents.csv.ann_XVII_vali_sum_rep',
            'ANNEXUREXVIIITRACEABILITYMATRIX' => 'frontend.documents.csv.ann_XVIII_trace_matr',
            'ANNXVPerfQualif' => 'frontend.documents.csv.ann_XV_data_quali_pro',
            'MAForRec' => 'frontend.documents.csv.mast_for_rec',
            'MAPacRec' => 'frontend.documents.csv.Mast_pac_rec',
            'QM' => 'frontend.documents.csv.quality_manual',
            'SMF' => 'frontend.documents.csv.site_master_file',
            'VMP' => 'frontend.documents.csv.valid_master_plan',

            default => 'frontend.documents.pdfpage',
        };
    }

    private function getNonSopAttachmentFieldMap()
    {
        return [
            'BOM' => [
                'billMatrial',
            ],

            'BMR' => [
                'batchManufacturingBmr',
            ],

            'BPR' => [
                'batchPackingRecordBpr',
            ],

            'MAForRec' => [
                'MasterFormulaRecordBMR',
            ],

            'MAPacRec' => [
                'MasterPackingRecord',
            ],

            'SMF' => [
                'SiteMasterFileatt',
            ],

            'QM' => [
                'file_attach_qm',
            ],

            'VMP' => [
                'file_attach_vmp',
            ],

            'PROVALIPROTOCOL' => [
                'ProValProtocol',
                'studyattachment',
            ],

            'PACKVALIREPORT' => [
                'PacValRepfile_attach',
                'studyattachment',
            ],

            'HOLDTIMESTUDYREPORT' => [
                'HolTimSutRepfile_attach',
                'htspattachement',
                'studyattachment',
            ],

            'HOLDTIMESTUDYPROTOCOL' => [
                'htspattachement',
                'studyattachment',
            ],

            'TEMPMAPPING' => [
                'TemMapProCumRepfile_attach',
                'studyattachment',
            ],

            'NGSP' => [
                'ForComANiGasProtocolfile_attach',
                'studyattachment',
            ],

            'NGSR' => [
                'attach_comp_nitrogen',
                'studyattachment',
            ],

            'PROVALIDRE' => [
                'file_attach_pvr',
                'validationreportattachment',
                'studyattachment',
            ],

            'PROVALIINTERRE' => [
                'pvir_attachment',
                'studyattachment',
            ],

            'PROCUMREPORT' => [
                'procumrepo_file_attach',
                'studyattachment',
            ],

            'REQULIFICATION' => [
                'rfmfattachement',
                'studyattachment',
            ],

            'REQULIFICATIONPROTOCOL' => [
                'aqpattachement',
                'studyattachment',
            ],

            'ANNEQUALPROTO' => [
                'annexureattachment',
                'studyattachment',
            ],

            'ANNEQUALREPORT' => [
                'annexurereportattachment',
                'studyattachment',
            ],

            'AAEUSERREQUESPECI' => [
                'afursattachement',
                'studyattachment',
            ],

            'PACKVALIPROTOCOL' => [
                'pvpattachement',
                'studyattachment',
            ],

            'STUDYPROTOCOL' => [
                'attachment_spt',
                'studyattachment',
            ],

            'STUDY' => [
                'attachment_srt',
                'studyattachment',
                'study_attachments',
            ],

            'EQUIPMENTHOLDREPORT' => [
                'attachment_ehtsr',
                'studyattachment',
            ],

            'EQUIPMENTHOLDPROTOCOL' => [
                'attachment_ehtsprt',
                'studyattachment',
            ],

            'ANNIGxPASSES' => ['annex_I_gxp_attachment'],
            'ANNIIRiskASSES' => ['annex_II_risk_attachment'],
            'ANNIIIERESASSES' => ['annex_III_eres_attachment'],
            'ANNIVPlanASSES' => ['annex_IV_plan_attachment'],
            'ANNVUserReqSpe' => ['annex_V_user_attachment'],
            'ANNVIFunReqSpe' => ['annex_VI_req_attachment'],
            'ANNVIIFunSpe' => ['annex_VII_fun_attachment'],
            'ANNVIIITechSpe' => ['annex_VIII_tech_attachment'],
            'ANNIXFunRiskASSES' => ['annex_IX_risk_attachment'],
            'ANNXDesignSpe' => ['annex_X_design_attachment'],
            'ANNXIConfiSpe' => ['annex_XI_confi_attachment'],
            'ANNXIIQualiProto' => ['annex_XII_qua_proto_attachment'],
            'ANNXIIIUnitInTest' => ['annex_XIII_unit_integ_attachment'],
            'ANNXIVDataMigPro' => ['annex_XIV_data_migra_attachment'],
            'ANNXVPerfQualif' => ['annex_XV_data_qualif_attachment'],
            'ANNEXUREXVIINSTALLATION' => ['annex_XVI_per_qualif_attachment'],
            'ANNEXUREXVIIVALIDATION' => ['annex_XVII_valid_summ_attachment'],
            'ANNEXUREXVIIITRACEABILITYMATRIX' => ['annex_XVIII_trac_matri_attachment'],
            'ANNEXUREXIXSYSTEMRETIREMENT' => ['annex_XIX_syst_retir_attachment'],
        ];
    }

    private function getAllKnownDocumentAttachmentFields()
    {
        return [
                'ForComANiGasProtocolfile_attach',
                'PacValRepfile_attach',
                'HolTimSutRepfile_attach',
                'TemMapProCumRepfile_attach',
                'billMatrial',
                'batchManufacturingBmr',
                'batchPackingRecordBpr',
                'MasterFormulaRecordBMR',
                'MasterPackingRecord',
                'SiteMasterFileatt',
                'ProValProtocol',
                'file_attach',
                'attach_cvpd',
                'attachment_srt',
                'attachment_spt',
                'attachment_ehtsr',
                'attachment_ehtsprt',
                'attach_comp_nitrogen',
                'file_attach_qm',
                'file_attach_vmp',
                'procumrepo_file_attach',
                'file_attach_pvr',
                'file_attach_cvrd',
                'attach_draft_doocument',
                'attach_effective_docuement',
        ];
    }

    private function getAllKnownDocumentContentAttachmentFields()
    {
        return [
                'hod_attachments',
                'pvir_attachment',
                'annex_I_gxp_attachment',
                'annex_II_risk_attachment',
                'annex_III_eres_attachment',
                'annex_IV_plan_attachment',
                'annex_V_user_attachment',
                'annex_VI_req_attachment',
                'annex_VII_fun_attachment',
                'annex_VIII_tech_attachment',
                'annex_IX_risk_attachment',
                'annex_X_design_attachment',
                'annex_XI_confi_attachment',
                'annex_XII_qua_proto_attachment',
                'annex_XIII_unit_integ_attachment',
                'annex_XIV_data_migra_attachment',
                'annex_XV_data_qualif_attachment',
                'htspattachement',
                'pvpattachement',
                'AIQPattachement',
                'AOQPattachement',
                'APQPattachement',
                'afqpattachement',
                'afqrattachement',
                'afursattachement',
                'aqpattachement',
                'aqrattachement',
                'pfmfattachement',
                'rfmfattachement',
                'annex_XVI_per_qualif_attachment',
                'annex_XVII_valid_summ_attachment',
                'annex_XVIII_trac_matri_attachment',
                'annex_XIX_syst_retir_attachment',
        ];
    }

    private function decodeDocumentAttachmentValue($value)
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            $files = [];

            foreach ($value as $item) {
                $files = array_merge(
                    $files,
                    $this->decodeDocumentAttachmentValue($item)
                );
            }

            return $files;
        }

        if (!is_string($value)) {
            return [];
        }

        $value = trim($value);

        if ($value === '') {
            return [];
        }

        /*
        |--------------------------------------------------------------------------
        | JSON array
        |--------------------------------------------------------------------------
        */

        $decoded = json_decode($value, true);

        if (
            json_last_error() === JSON_ERROR_NONE
            && is_array($decoded)
        ) {
            return $this->decodeDocumentAttachmentValue($decoded);
        }

        /*
        |--------------------------------------------------------------------------
        | Serialized array
        |--------------------------------------------------------------------------
        */

        $unserialized = @unserialize($value);

        if (is_array($unserialized)) {
            return $this->decodeDocumentAttachmentValue($unserialized);
        }

        return [$value];
    }

    private function resolveUploadedAttachmentPath($file)
    {
        if (!is_string($file) || trim($file) === '') {
            return null;
        }

        $file = trim($file);

        $file = preg_replace('/#.*$/', '', $file);
        $file = preg_replace('/\?.*$/', '', $file);

        $urlPath = parse_url($file, PHP_URL_PATH);

        if (!empty($urlPath)) {
            $file = ltrim($urlPath, '/');
        }

        $baseName = basename($file);

        $possiblePaths = [
            public_path($file),
            public_path('upload/' . $file),
            public_path('upload/' . $baseName),
            public_path('upload/document/' . $file),
            public_path('upload/document/' . $baseName),
            storage_path('app/public/' . $file),
            storage_path('app/public/' . $baseName),
        ];

        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];

        foreach ($possiblePaths as $possiblePath) {

            if (!file_exists($possiblePath)) {
                continue;
            }

            $extension = strtolower(
                pathinfo(
                    $possiblePath,
                    PATHINFO_EXTENSION
                )
            );

            if (!in_array($extension, $allowedExtensions, true)) {
                continue;
            }

            return realpath($possiblePath) ?: $possiblePath;
        }

        return null;
    }

    private function getNonSopDocumentPdfPaths($document, $documentContent = null)
    {
        $pdfPaths = [];

        if (!$document) {
            return $pdfPaths;
        }

        $documentTypeId = (string) $document->document_type_id;

        $fieldMap = $this->getNonSopAttachmentFieldMap();

        /*
        |--------------------------------------------------------------------------
        | First priority: fields mapped to current document type
        |--------------------------------------------------------------------------
        */

        $mappedFields = $fieldMap[$documentTypeId] ?? [];

        /*
        |--------------------------------------------------------------------------
        | Fallback: every real upload field found in this controller
        |--------------------------------------------------------------------------
        |
        | This handles future/other non-SOP types without writing another if block.
        |--------------------------------------------------------------------------
        */

        $documentFields = array_values(
            array_unique(
                array_merge(
                    $mappedFields,
                    $this->getAllKnownDocumentAttachmentFields()
                )
            )
        );

        $contentFields = array_values(
            array_unique(
                array_merge(
                    $mappedFields,
                    $this->getAllKnownDocumentContentAttachmentFields()
                )
            )
        );

        foreach ($documentFields as $fieldName) {

            $attributes = $document->getAttributes();

            if (!array_key_exists($fieldName, $attributes)) {
                continue;
            }

            $files = $this->decodeDocumentAttachmentValue(
                $attributes[$fieldName]
            );

            foreach ($files as $file) {

                $attachmentPath = $this->resolveUploadedAttachmentPath($file);

                if (
                    $attachmentPath
                    && !in_array($attachmentPath, $pdfPaths, true)
                ) {
                    $pdfPaths[] = $attachmentPath;
                }
            }
        }

        if ($documentContent) {

            foreach ($contentFields as $fieldName) {

                $attributes = $documentContent->getAttributes();

                if (!array_key_exists($fieldName, $attributes)) {
                    continue;
                }

                $files = $this->decodeDocumentAttachmentValue(
                    $attributes[$fieldName]
                );

                foreach ($files as $file) {

                    $attachmentPath = $this->resolveUploadedAttachmentPath($file);

                    if ($attachmentPath && !in_array($attachmentPath, $pdfPaths, true)) {
                        $pdfPaths[] = $attachmentPath;
                    }
                }
            }
        }

        return $pdfPaths;
    }

    public function printDownloadPDF($id)
    {
        $request = request();

        // ============================================================
        // BASIC VALIDATION
        // ============================================================

        if (!$request->document_request_id) {
            toastr()->error('Please select Request ID.');
            return redirect()->back();
        }

        if (!$request->issued_date) {
            toastr()->error('Issued Date is required.');
            return redirect()->back();
        }

        // ============================================================
        // COPY TYPE VALIDATION
        // ============================================================

        if (!$request->copy_type) {
            toastr()->error('Copy Type is required.');
            return redirect()->back();
        }

        $allowedCopyTypes = [
            'Controlled Copy',
            'Display Copy',
            'Uncontrolled Copy',
            'Reference Copy',
            'Obsoleted Copy',
            'Issued Copy',
        ];

        if (!in_array($request->copy_type, $allowedCopyTypes, true)) {
            toastr()->error('Invalid Copy Type selected.');
            return redirect()->back();
        }

        // Selected Copy Type for PRINT PDF only
        $copyType = $request->copy_type;

        // ============================================================
        // DOCUMENT
        // ============================================================

        $document = Document::find($id);

        if (!$document) {
            toastr()->error('Document not found.');
            return redirect()->back();
        }

        // ============================================================
        // DOCUMENT REQUEST
        // ============================================================

        $documentRequest = DocumentRequest::where('id', $request->document_request_id)
            ->where('document_id', $document->id)
            ->where('status', 'Request For Print')
            ->first();

        if (!$documentRequest) {
            toastr()->error(
                'Selected request is invalid, closed or does not belong to this document.'
            );

            return redirect()->back();
        }

        // ============================================================
        // PAGE NUMBER VALIDATION
        // ============================================================

        $pageNo = null;

        $printSopType = $documentRequest->print_sop_type;

        if ($printSopType === 'single_page_print') {

            if (!$request->page_no) {
                toastr()->error('Please enter Page No.');
                return redirect()->back();
            }

            $pageNo = (int) $request->page_no;

            if ($pageNo < 1) {
                toastr()->error('Page No. must be at least 1.');
                return redirect()->back();
            }
        }

        // ============================================================
        // REQUEST ALREADY USED CHECK
        // ============================================================

        $alreadyUsedInDownload = DownloadHistory::where(
            'document_request_id',
            $documentRequest->id
        )->exists();

        $alreadyUsedInPrint = PrintHistory::where(
            'document_request_id',
            $documentRequest->id
        )->exists();

        if ($alreadyUsedInDownload || $alreadyUsedInPrint) {
            toastr()->error('This Request ID has already been used.');
            return redirect()->back();
        }

        // ============================================================
        // REQUEST DETAILS
        // ============================================================

        $formattedRequestId = $documentRequest->request_id
            ?? ('Request-' . str_pad($documentRequest->record, 3, '0', STR_PAD_LEFT));

        $issuedCopies = (int) $documentRequest->number_of_copies;

        $printReason = $documentRequest->reason;

        $issuedDate = $request->issued_date;

        $issuedById = Auth::id();

        $issuedByName = Auth::user()->name;

        $issuanceTo = $documentRequest->request_to;

        $issuedToUser = User::find($issuanceTo);

        if (!$issuedToUser) {
            toastr()->error('Request To user is not available.');
            return redirect()->back();
        }

        $issuedToName = $issuedToUser->name;

        $issuedToDepartment = Department::where(
            'id',
            $issuedToUser->departmentid
        )->value('name');

        if ($issuedCopies < 1) {
            toastr()->error('Number of issued copies must be at least 1.');
            return redirect()->back();
        }

        // ============================================================
        // PRINT DATE
        // ONLY FOR PRINT PDF
        // ============================================================

        $printDate = Carbon::now()->format('d-m-Y');

        // Static Format No.
        // ONLY FOR PRINT PDF
        $formatNo = 'CQA/001/F2-00';

        // ============================================================
        // ROLE
        // ============================================================

        $roleIds = DB::table('user_roles')
            ->where('user_id', Auth::id())
            ->pluck('role_id')
            ->filter()
            ->map(function ($roleId) {
                return (int) $roleId;
            })
            ->unique()
            ->values()
            ->toArray();

        if (empty($roleIds)) {
            toastr()->error('No role is assigned to your account.');
            return redirect()->back();
        }

        // ============================================================
        // PRINT CONTROL
        // ============================================================

        $controls = PrintControl::whereIn('role_id', $roleIds)
            ->orderByDesc('id')
            ->first();

        if (!$controls) {
            toastr()->error(
                'There is no print control configured for your assigned roles.'
            );

            return redirect()->back();
        }

        // ============================================================
        // DEPARTMENT
        // ============================================================

        $departmentId = $document->department_id;

        if (!$departmentId) {
            toastr()->error(
                'Department is not associated with this document.'
            );

            return redirect()->back();
        }

        $documents = Document::where('department_id', $departmentId)
            ->orderBy('id')
            ->get();

        $currentId = 1;

        foreach ($documents as $key => $doc) {

            if ((int) $doc->id === (int) $document->id) {
                $currentId = $key + 1;
                break;
            }
        }

        // ============================================================
        // PDF DATA
        // ============================================================

        set_time_limit(180);

        $data = Document::find($id);

        $data->department = Department::find($data->department_id);

        $data['originator'] = User::where(
            'id',
            $data->originator_id
        )->value('name');

        $data['originator_email'] = User::where(
            'id',
            $data->originator_id
        )->value('email');

        $data['document_type_name'] = DocumentType::where(
            'id',
            $data->document_type_id
        )->value('name');

        $data['document_type_code'] = DocumentType::where(
            'id',
            $data->document_type_id
        )->value('typecode');

        $data['document_division'] = Division::where(
            'id',
            $data->division_id
        )->value('name');

        $documentContent = DocumentContent::where(
            'document_id',
            $id
        )->first();

        $data['document_content'] = $documentContent;

        $data['year'] = Carbon::parse(
            $data->created_at
        )->format('Y');

        $time = Carbon::now();

        // ============================================================
        // PDF VIEW
        // ============================================================

        $viewName = $this->getDocumentPdfViewName(
            $data->document_type_id
        );

        // ============================================================
        // DOWNLOAD LIMIT
        // ============================================================

        $limitResult = $this->checkDocumentDownloadLimit(
            $controls,
            Auth::id(),
            $document->id
        );

        if (!$limitResult['allowed']) {
            toastr()->error($limitResult['message']);
            return redirect()->back();
        }

        $bladeGeneratedTypes = ['SOP', 'FPS', 'IPS', 'CVS', 'RMS', 'PMS', 'PIAS', 'MFPS', 'MFPSTP', 'FPSTP', 'IPSTP', 'CVSTP', 'RMSTP', 'SPEC', 'STP', 'TDS', 'GTP',];

        $sourcePdfPaths = [];

        if (!in_array(
            $document->document_type_id,
            $bladeGeneratedTypes,
            true
        )) {

            $sourcePdfPaths = $this->getNonSopDocumentPdfPaths(
                $document,
                $documentContent
            );

            if (empty($sourcePdfPaths)) {
                toastr()->error(
                    'No printable PDF or image attachment was found for this document.'
                );

                return redirect()->back();
            }
        }

        // ============================================================
        // DOWNLOAD HISTORY
        // ============================================================

        $download = new DownloadHistory();

        $download->document_id = $document->id;

        $download->document_request_id = $documentRequest->id;

        $download->request_id = $formattedRequestId;

        $download->user_id = $issuedById;

        $download->issued_by = $issuedById;

        $download->issued_by_name = $issuedByName;

        $download->role_id = Auth::user()->role;

        $download->date = Carbon::now()->format('d-m-Y');

        $download->issued_date = Carbon::parse(
            $issuedDate
        )->format('Y-m-d');

        $download->issue_copies = $issuedCopies;

        $download->issued_copies = $issuedCopies;

        $download->total_issued_copies = $issuedCopies;

        $download->copy_number_range =
            str_pad(1, 3, '0', STR_PAD_LEFT)
            . '-'
            . str_pad($issuedCopies, 3, '0', STR_PAD_LEFT);

        $download->print_reason = $printReason;

        $download->document_number = $document->document_number;

        $download->document_printed_copies = $issuedCopies;

        $download->issuance_to = $issuanceTo;

        $download->issued_to_name = $issuedToName;

        $download->department = $issuedToDepartment;

        $download->issued_to_department = $issuedToDepartment;

        $download->issued_reason = $printReason;

        // NEW
        $download->copy_type = $copyType;

        $download->save();
        $this->closeDocumentRequestAfterIssue($documentRequest, 'Download');
        // ============================================================
        // GENERATE PRINT PDF
        // ============================================================

        return $this->downloadIssuedDocumentCopies(
            $viewName,
            [
                'data' => $data,

                'time' => $time,

                'document' => $document,

                'documents' => $documents,

                'currentId' => $currentId,

                'requestId' => $formattedRequestId,

                'issuedByName' => $issuedByName,

                'issuedById' => $issuedById,

                'issuedDate' => $issuedDate,

                'issuedToName' => $issuedToName,

                'issuedToDepartment' => $issuedToDepartment,

                'printReason' => $printReason,

                'totalIssuedCopies' => $issuedCopies,

                // ====================================================
                // NEW PRINT ONLY VALUES
                // ====================================================

                'copyType' => $copyType,

                'printDate' => $printDate,

                'formatNo' => $formatNo,
            ],
            $issuedCopies,
            $document,
            $sourcePdfPaths,
            $pageNo
        );
    }

    private function downloadIssuedDocumentCopies($viewName, array $viewData, int $totalCopies, $document, array $sourcePdfPaths = [], ?int $pageNo = null) {
        $temporaryFiles = [];

        try {
            if ($totalCopies < 1) {
                throw new \RuntimeException(
                    'Total copies must be at least 1.'
                );
            }

            if (!class_exists('FPDF')) {

                $fpdfPath = base_path('vendor/setasign/fpdf/fpdf.php');

                if (!file_exists($fpdfPath)) {
                    throw new \RuntimeException(
                        'FPDF file not found at: '
                        . $fpdfPath
                    );
                }
                require_once $fpdfPath;
            }

            if (!class_exists(\setasign\Fpdi\Fpdi::class)) {
                throw new \RuntimeException(
                    'FPDI package is not available.'
                );
            }

            $temporaryDirectory = storage_path('app/issued-document-pdfs');

            if (!is_dir($temporaryDirectory)) {
                $directoryCreated = mkdir($temporaryDirectory, 0775,
                    true
                );

                if (!$directoryCreated && !is_dir($temporaryDirectory)) {
                    throw new \RuntimeException(
                        'Unable to create temporary PDF directory.'
                    );
                }
            }

            $validSourcePdfPaths = [];

            foreach ($sourcePdfPaths as $sourceAttachmentPath) {

                if (!is_string($sourceAttachmentPath) || !file_exists($sourceAttachmentPath)) {
                    continue;
                }

                $extension = strtolower(
                    pathinfo($sourceAttachmentPath,
                        PATHINFO_EXTENSION
                    )
                );

                if ($extension === 'pdf') {

                    $realPath = realpath($sourceAttachmentPath) ?: $sourceAttachmentPath;

                    if (!in_array($realPath, $validSourcePdfPaths,
                            true)) {
                        $validSourcePdfPaths[] = $realPath;
                    }
                    continue;
                }

                if (in_array($extension, ['jpg', 'jpeg', 'png'],
                        true)) {
                    $imagePdfPath = $temporaryDirectory . DIRECTORY_SEPARATOR . 'attachment-image-' . uniqid('', true) . '.pdf';

                    $imagePdf = new \setasign\Fpdi\Fpdi();

                    list($imageWidthPixel, $imageHeightPixel) = getimagesize($sourceAttachmentPath);

                    if (!$imageWidthPixel || !$imageHeightPixel) {
                        continue;
                    }

                    $orientation = $imageWidthPixel > $imageHeightPixel ? 'L' : 'P';

                    $pageWidth = $orientation === 'L' ? 297 : 210;

                    $pageHeight = $orientation === 'L' ? 210 : 297;

                    $margin = 10;

                    $availableWidth = $pageWidth - ($margin * 2);

                    $availableHeight = $pageHeight - ($margin * 2);

                    $imageRatio = $imageWidthPixel / $imageHeightPixel;

                    $availableRatio = $availableWidth / $availableHeight;

                    if ($imageRatio > $availableRatio) {

                        $renderWidth = $availableWidth;

                        $renderHeight = $renderWidth / $imageRatio;

                    } else {
                        $renderHeight = $availableHeight;
                        $renderWidth = $renderHeight * $imageRatio;
                    }

                    $imageX = ($pageWidth - $renderWidth) / 2;

                    $imageY = ($pageHeight - $renderHeight) / 2;

                    $imagePdf->AddPage($orientation,
                        [$pageWidth, $pageHeight,]
                    );

                    $imagePdf->Image($sourceAttachmentPath, $imageX, $imageY, $renderWidth, $renderHeight);

                    $imagePdf->Output('F', $imagePdfPath);

                    if (file_exists($imagePdfPath)) {

                        $temporaryFiles[] = $imagePdfPath;

                        $validSourcePdfPaths[] = $imagePdfPath;
                    }
                }
            }

            if (empty($validSourcePdfPaths)) {

                $sourcePdf = PDF::loadView($viewName, $viewData)->setOptions([
                    'defaultFont' =>'sans-serif',

                    'isHtml5ParserEnabled' =>true,

                    'isRemoteEnabled' =>true,

                    'isPhpEnabled' =>true,
                ]);

                $sourcePdf->setPaper('A4','portrait');

                $sourcePdf->render();

                $domPdf = $sourcePdf->getDomPDF();

                $canvas = $domPdf->getCanvas();

                $height = $canvas->get_height();

                $width = $canvas->get_width();

                $watermarkText = strtoupper(
                    trim((string) ($viewData['copyType'] ?? ''))
                );

                if (!empty($watermarkText)) {

                    $canvas->page_script('$pdf->set_opacity(0.2,"Multiply");');

                    $font = $domPdf->getFontMetrics()->get_font('sans-serif','bold');

                    $fontSize = 25;

                    $textWidth = $domPdf->getFontMetrics()->getTextWidth($watermarkText, $font, $fontSize);

                    $canvas->page_text(($width - $textWidth) / 2, ($height / 2) + 50, $watermarkText, $font, $fontSize, [0, 0, 0], 0.9, 6, -20);
                }

                $generatedSourcePath = $temporaryDirectory . DIRECTORY_SEPARATOR . 'source-document-' . $document->id . '-' . uniqid('', true) . '.pdf';

                $sourceOutput = $sourcePdf->output();

                if (empty($sourceOutput)) {
                    throw new \RuntimeException(
                        'Generated source PDF is empty.'
                    );
                }

                $writtenBytes = file_put_contents($generatedSourcePath, $sourceOutput);

                if ($writtenBytes === false) {
                    throw new \RuntimeException(
                        'Unable to save generated source PDF.'
                    );
                }

                $temporaryFiles[] = $generatedSourcePath;

                $validSourcePdfPaths[] = $generatedSourcePath;
            }

            // ================= NEW: Build global page map =================
            $pageMap = [];

            foreach ($validSourcePdfPaths as $sourcePdfPath) {

                $probeFpdi = new \setasign\Fpdi\Fpdi();

                $pageCount = $probeFpdi->setSourceFile($sourcePdfPath);

                for ($localPage = 1; $localPage <= $pageCount; $localPage++) {
                    $pageMap[] = [
                        'path' => $sourcePdfPath,
                        'page' => $localPage,
                    ];
                }
            }

            $totalSourcePages = count($pageMap);

            if ($totalSourcePages < 1) {
                throw new \RuntimeException(
                    'Source document has no printable pages.'
                );
            }

            $selectedPages = $pageMap;

            if ($pageNo !== null) {

                if ($pageNo < 1 || $pageNo > $totalSourcePages) {
                    throw new \RuntimeException(
                        'Invalid Page No. This document has only ' . $totalSourcePages . ' page(s).'
                    );
                }

                $selectedPages = [ $pageMap[$pageNo - 1] ];
            }
            // ===================================================================

            $requestId = $viewData['requestId'] ?? 'N/A';

            $issuedByName = $viewData['issuedByName'] ?? 'N/A';

            $issuedDate = $viewData['issuedDate'] ?? null;

            if (!empty($issuedDate)) {
                try {
                    $formattedIssuedDate = Carbon::parse($issuedDate)->format('d-m-Y');

                } catch (\Throwable $e) {
                    $formattedIssuedDate = (string) $issuedDate;
                }

            } else {
                $formattedIssuedDate = 'N/A';
            }

            $finalPdf = new \setasign\Fpdi\Fpdi();

            $finalPdf->SetAutoPageBreak(false);

            $lastLoadedSourcePath = null;

            for ($copyNumber = 1; $copyNumber <= $totalCopies; $copyNumber++) {
                $formattedCopyNumber = str_pad($copyNumber, 3, '0', STR_PAD_LEFT);

                foreach ($selectedPages as $pageEntry) {

                    $sourcePdfPath = $pageEntry['path'];

                    $sourcePageNumber = $pageEntry['page'];

                    if ($lastLoadedSourcePath !== $sourcePdfPath) {
                        $finalPdf->setSourceFile($sourcePdfPath);
                        $lastLoadedSourcePath = $sourcePdfPath;
                    }

                    $templateId = $finalPdf->importPage($sourcePageNumber);

                    $pageSize = $finalPdf->getTemplateSize($templateId);

                    $pageWidth = $pageSize['width'];

                    $pageHeight = $pageSize['height'];

                    $orientation = $pageWidth > $pageHeight ? 'L' : 'P';

                    $finalPdf->AddPage($orientation,
                        [
                            $pageWidth, $pageHeight,
                        ]
                    );

                    $finalPdf->useTemplate($templateId, 0, 0, $pageWidth, $pageHeight);

                    $finalPdf->SetTextColor(0, 0, 0);

                    $finalPdf->SetDrawColor(80, 80, 80);

                    $finalPdf->SetLineWidth(0.15);

                    $leftMargin = 7;
                    $topY = 3.5;
                    $topTextHeight = 4;

                    $masterCopyReservedWidth = 46;

                    $usableTopWidth = $pageWidth - $leftMargin - $masterCopyReservedWidth;

                    $dateWidth = $usableTopWidth * 0.35;

                    $requestWidth = $usableTopWidth * 0.45;

                    $copyWidth = $usableTopWidth * 0.20;

                    $finalPdf->SetFont( 'Arial', 'B', 7);

                    $finalPdf->SetXY($leftMargin, $topY);

                    $finalPdf->Cell($dateWidth, $topTextHeight, 'Date: ' . $this->sanitizePdfText($formattedIssuedDate), 0, 0, 'L');

                    $finalPdf->SetXY(
                        $leftMargin + $dateWidth, $topY
                    );

                    $finalPdf->Cell($requestWidth, $topTextHeight, 'Request No: ' . $this->sanitizePdfText($requestId), 0, 0, 'C');

                    $finalPdf->SetXY($leftMargin + $dateWidth + $requestWidth, $topY);

                    $finalPdf->Cell($copyWidth, $topTextHeight, 'Copy No.: ' . $formattedCopyNumber, 0, 0, 'R');

                    $firstSeparatorX = $leftMargin + $dateWidth;

                    $secondSeparatorX = $leftMargin + $dateWidth + $requestWidth;

                    $finalPdf->Line( $firstSeparatorX, 3, $firstSeparatorX, 9);

                    $finalPdf->Line($secondSeparatorX, 3, $secondSeparatorX, 9);

                    $bottomLineY = $pageHeight - 8;

                    $bottomTextY = $pageHeight - 4;

                    $bottomLeftMargin = 7;
                    $bottomRightMargin = 7;

                    $finalPdf->Line(
                        $bottomLeftMargin,
                        $bottomLineY,
                        $pageWidth
                        - $bottomRightMargin,
                        $bottomLineY
                    );

                    $finalPdf->SetFont(
                        'Arial',
                        'B',
                        7
                    );

                    $disclaimerText = 'Document printed from master electronically & signature is not required.';

                    $finalPdf->Text(
                        $bottomLeftMargin,
                        $bottomTextY,
                        $this->sanitizePdfText($disclaimerText)
                    );

                    $issuedByText = 'Issued By: ' . $this->sanitizePdfText($issuedByName);

                    $issuedByTextWidth = $finalPdf->GetStringWidth($issuedByText);

                    $issuedByX = $pageWidth - $bottomRightMargin - $issuedByTextWidth;

                    $finalPdf->Text($issuedByX, $bottomTextY, $issuedByText);
                }
            }

            $documentNumber = $document->document_number ?? ( 'document-' . $document->id);

            $safeDocumentNumber = preg_replace('/[^A-Za-z0-9\-_]/', '-', $documentNumber);

            $safeDocumentNumber = trim($safeDocumentNumber, '-');

            if (empty($safeDocumentNumber)) {
                $safeDocumentNumber = 'document-' . $document->id;
            }

            $fileName = $safeDocumentNumber . '-issued-copies.pdf';

            $finalOutput = $finalPdf->Output('S');

            if (empty($finalOutput)) {
                throw new \RuntimeException(
                    'Final issued PDF output is empty.'
                );
            }

            foreach ($temporaryFiles as $temporaryFile) { if (file_exists($temporaryFile)) {
                    @unlink($temporaryFile);
                }
            }

            return response($finalOutput, 200, [
                    'Content-Type' =>'application/pdf',

                    'Content-Disposition' => 'attachment; filename="' . $fileName . '"',

                    'Content-Length' => strlen($finalOutput),

                    'Cache-Control' => 'private, no-store, no-cache, must-revalidate',

                    'Pragma' => 'no-cache',

                    'Expires' => '0',
                ]
            );

        } catch (\Throwable $e) {

            foreach ($temporaryFiles as $temporaryFile) {
                if (file_exists($temporaryFile)) {
                    @unlink($temporaryFile);
                }
            }

            \Log::error(
                'Issued PDF generation failed',
                [
                    'document_id' => $document->id ?? null,
                    'document_number' => $document->document_number ?? null,
                    'source_pdf_paths' => $sourcePdfPaths,
                    'total_copies' => $totalCopies,
                    'page_no' => $pageNo,   // <-- NEW (optional)
                    'error_message' => $e->getMessage(),
                    'error_file' => $e->getFile(),
                    'error_line' => $e->getLine(),
                    'error_trace' => $e->getTraceAsString(),
                ]
            );

            toastr()->error('Unable to generate issued PDF: ' . $e->getMessage());

            return redirect()->back();
        }
    }

    private function replicateDocumentGrid($oldDocumentId,$newDocumentId,$identifier) {
        $grid = DocumentGrid::where('document_type_id', $oldDocumentId)->where('identifier', $identifier)->first();

        if (!$grid) {
            return;
        }

        $newGrid = $grid->replicate();

        $newGrid->document_type_id = $newDocumentId;

        $newGrid->identifier = $identifier;

        $newGrid->save();
    }

    private function replicateTdsDocumentGrid($oldDocumentId, $newDocumentId, $identifier) {
        $grid = TDSDocumentGrid::where('tds_id', $oldDocumentId)->where(
                'identifier',
                $identifier
            )->first();

        if (!$grid) {
            return;
        }

        $newGrid =
            $grid->replicate();

        $newGrid->tds_id =
            $newDocumentId;

        $newGrid->identifier =
            $identifier;

        $newGrid->save();
    }

    private function closeDocumentRequestAfterIssue(DocumentRequest $documentRequest, string $actionLabel)
    {
        try {
            // Sirf QA Approval (stage 2) wali request hi close hogi
            if ((string) $documentRequest->stage !== '3') {
                return;
            }

            $previousStatus      = $documentRequest->status;
            $previousCompletedBy = $documentRequest->completed_by;
            $previousCompletedOn = $documentRequest->completed_on;

            $comment = 'Document ' . strtolower($actionLabel) . ' completed. Request closed automatically.';

            $documentRequest->stage            = '4';
            $documentRequest->status           = 'Closed - Done';
            $documentRequest->completed_by     = Auth::user()->name;
            $documentRequest->completed_on     = Carbon::now()->format('d-M-Y');
            $documentRequest->complete_comment = $comment;
            $documentRequest->save();

            $history = new DocumentRequestAuditTrial();
            $history->document_request_id = $documentRequest->id;
            $history->activity_type       = 'Approved By, Approved On';
            $history->previous            = empty($previousCompletedBy)
                ? 'Null'
                : $previousCompletedBy . ' , ' . $previousCompletedOn;
            $history->current             = $documentRequest->completed_by . ' , ' . $documentRequest->completed_on;
            $history->comment             = $comment;
            $history->action              = 'Approved';
            $history->user_id             = Auth::id();
            $history->user_name           = Auth::user()->name;
            $history->user_role           = RoleGroup::where('id', Auth::user()->role)->value('name');
            $history->origin_state        = $previousStatus;
            $history->change_from         = $previousStatus;
            $history->change_to           = 'Closed - Done';
            $history->stage               = 'Closed - Done';
            $history->action_name         = empty($previousCompletedBy) ? 'New' : 'Update';
            $history->save();

        } catch (\Throwable $e) {
            \Log::error('Auto close document request failed', [
                'document_request_id' => $documentRequest->id ?? null,
                'error'               => $e->getMessage(),
            ]);
        }
    }

    private function annexureIsEmpty($html): bool
    {
        return trim(strip_tags(
            html_entity_decode((string) $html, ENT_QUOTES | ENT_HTML5, 'UTF-8')
        )) === '';
    }

    private function normalizeAnnexureContent($html): string
    {
        $html = html_entity_decode((string) $html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Image: sirf src ka hash compare hoga (alt, class, size ignore)
        $html = preg_replace_callback(
            '/<img\b[^>]*\bsrc\s*=\s*["\']([^"\']*)["\'][^>]*>/i',
            function ($m) {
                return ' [[IMG:' . md5($m[1]) . ']] ';
            },
            $html
        );

        // Table cell aur row ki boundary bachao, taaki cell/row ka badlav pakda jaye
        $html = preg_replace('#</(td|th)\s*>#i', ' [[TD]] ', $html);
        $html = preg_replace('#</(tr|p|div|li|h[1-6]|ul|ol|table)\s*>#i', ' [[BR]] ', $html);
        $html = preg_replace('#<br\s*/?>#i', ' [[BR]] ', $html);

        // Saare tags hatao (class, style, data-row, id sab chale jayenge)
        $text = strip_tags($html);

        // Non-breaking space aur invisible characters ko normal space banao
        $text = str_replace(["\xC2\xA0", "\xE2\x80\x8B", "\xEF\xBB\xBF"], ' ', $text);

        // Extra whitespace saaf
        $text = preg_replace('/\s+/u', ' ', $text);

        // Khali line / khali cell ka noise hatao
        $text = preg_replace('/(?:\s*\[\[BR\]\]\s*){2,}/', ' [[BR]] ', $text);
        $text = preg_replace('/(?:\s*\[\[TD\]\]\s*){2,}/', ' [[TD]] ', $text);

        // Shuru aur end ke separators hatao
        $text = preg_replace('/^(?:\s*\[\[(?:BR|TD)\]\]\s*)+/', '', $text);
        $text = preg_replace('/(?:\s*\[\[(?:BR|TD)\]\]\s*)+$/', '', $text);

        return trim($text);
    }

    /**
     * Return: [annexure original index => annexure revision count]
     * Example: [0 => 0, 1 => 2]  =>  F1-00, F2-02
     */
    private function getAnnexureRevisionMap($document): array
    {
        $number = (string) $document->document_number;   // SOP/QA/004-01

        if (!preg_match('/^(.*)-(\d+)$/', $number, $m)) {
            return [];
        }

        $base       = $m[1];          // SOP/QA/004
        $currentRev = (int) $m[2];    // 1

        // Same document ke saare revisions (00, 01, 02 ...) current tak
        $chain = Document::where('document_number', 'like', $base . '-%')
            ->get()
            ->map(function ($doc) use ($base) {
                if (preg_match(
                    '/^' . preg_quote($base, '/') . '-(\d+)$/',
                    (string) $doc->document_number,
                    $mm
                )) {
                    $doc->rev_no = (int) $mm[1];
                    return $doc;
                }
                return null;
            })
            ->filter(function ($doc) use ($currentRev) {
                return $doc && $doc->rev_no <= $currentRev;
            })
            ->sortBy('rev_no');

        $previous  = [];
        $revisions = [];

        foreach ($chain as $doc) {

            $content = DocumentContent::where('document_id', $doc->id)->first();

            if (!$content || empty($content->annexuredata)) {
                continue;
            }

            $items = @unserialize($content->annexuredata);

            if (!is_array($items)) {
                continue;
            }

            foreach ($items as $index => $html) {

                if ($this->annexureIsEmpty($html)) {
                    continue;
                }

                $normalized = $this->normalizeAnnexureContent($html);

                if (!array_key_exists($index, $previous)) {
                    // Annexure pehli baar mila -> uska revision 00
                    $revisions[$index] = $revisions[$index] ?? 0;
                } elseif ($previous[$index] !== $normalized) {
                    // Pichle revision se content badla -> +1
                    $revisions[$index] = ($revisions[$index] ?? 0) + 1;
                }

                $previous[$index] = $normalized;
            }
        }

        return $revisions;
    }

    public function uploadImage(Request $request)
    {
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/procedure_images'), $filename);

            return response()->json([
                'link' => url('uploads/procedure_images/' . $filename)
            ]);
        }
        return response()->json(['error' => 'No file uploaded'], 400);
    }

    public function previewAttachment(Request $request, $id)
    {
        set_time_limit(300);
        ini_set('memory_limit', '1024M');

        $document = Document::findOrFail($id);

        $documentContent = DocumentContent::where(
            'document_id',
            $id
        )->first();

        // Original attachment ka path request se lo
        $requestedFile = $request->query('file');

        if (empty($requestedFile)) {
            abort(404, 'Attachment not found.');
        }

        // Path ko resolve karo
        $sourcePath = $this->resolveUploadedAttachmentPath($requestedFile);

        if (!$sourcePath || !file_exists($sourcePath)) {
            abort(404, 'Attachment file not found.');
        }

        // Security: sirf isi document ke registered attachments allow honge
        $allowedPaths = [];

        foreach ([$document, $documentContent] as $attachmentModel) {

            if (!$attachmentModel) {
                continue;
            }

            foreach ($attachmentModel->getAttributes() as $value) {

                $files = $this->decodeDocumentAttachmentValue($value);

                foreach ($files as $file) {

                    $resolvedPath = $this->resolveUploadedAttachmentPath($file);

                    if ($resolvedPath) {
                        $allowedPaths[] = $resolvedPath;
                    }
                }
            }
        }

        $allowedPaths = array_unique($allowedPaths);

        if (!in_array($sourcePath, $allowedPaths, true)) {
            abort(403, 'This file is not attached to the selected document.');
        }

        $batchNo = trim((string) ($document->attBatchNo ?? ''));

        $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));

        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];

        if (!in_array($extension, $allowedExtensions, true)) {
            abort(415, 'Unsupported attachment format.');
        }

        // Batch No. empty hai to original attachment dikhao
        if ($batchNo === '') {
            return response()->file($sourcePath, [
                'Content-Disposition' => 'inline',
            ]);
        }

        // FPDF load
        if (!class_exists('FPDF')) {
            $fpdfPath = base_path('vendor/setasign/fpdf/fpdf.php');

            if (!file_exists($fpdfPath)) {
                throw new \RuntimeException('FPDF library not found.');
            }

            require_once $fpdfPath;
        }

        if (!class_exists(\setasign\Fpdi\Fpdi::class)) {
            throw new \RuntimeException('FPDI library not found.');
        }

        $temporaryDirectory = storage_path('app/attachment-preview');

        if (!is_dir($temporaryDirectory)) {
            mkdir($temporaryDirectory, 0775, true);
        }

        $temporaryPdfPath = null;

        try {

            $pdfSourcePath = $sourcePath;

            /*
            |--------------------------------------------------------------------------
            | Convert image to temporary PDF
            |--------------------------------------------------------------------------
            */

            if (in_array($extension, ['jpg', 'jpeg', 'png'], true)) {

                $imageSize = getimagesize($sourcePath);

                if (!$imageSize) {
                    throw new \RuntimeException('Invalid image attachment.');
                }

                [$imageWidth, $imageHeight] = $imageSize;

                $orientation = $imageWidth > $imageHeight ? 'L' : 'P';

                $pageWidth = $orientation === 'L' ? 297 : 210;
                $pageHeight = $orientation === 'L' ? 210 : 297;

                $margin = 10;

                $availableWidth = $pageWidth - ($margin * 2);
                $availableHeight = $pageHeight - ($margin * 2);

                $imageRatio = $imageWidth / $imageHeight;
                $availableRatio = $availableWidth / $availableHeight;

                if ($imageRatio > $availableRatio) {
                    $renderWidth = $availableWidth;
                    $renderHeight = $renderWidth / $imageRatio;
                } else {
                    $renderHeight = $availableHeight;
                    $renderWidth = $renderHeight * $imageRatio;
                }

                $imageX = ($pageWidth - $renderWidth) / 2;
                $imageY = ($pageHeight - $renderHeight) / 2;

                $temporaryPdfPath = $temporaryDirectory
                    . DIRECTORY_SEPARATOR
                    . 'preview-image-' . uniqid() . '.pdf';

                $imagePdf = new \setasign\Fpdi\Fpdi();

                $imagePdf->AddPage(
                    $orientation,
                    [$pageWidth, $pageHeight]
                );

                $imagePdf->Image(
                    $sourcePath,
                    $imageX,
                    $imageY,
                    $renderWidth,
                    $renderHeight
                );

                $imagePdf->Output('F', $temporaryPdfPath);

                $pdfSourcePath = $temporaryPdfPath;
            }

            /*
            |--------------------------------------------------------------------------
            | Detect Batch No. positions using existing OCR helper
            |--------------------------------------------------------------------------
            */

            $batchPositions = $this->extractBatchNoPositions(
                $pdfSourcePath
            );

            /*
            |--------------------------------------------------------------------------
            | Create preview PDF without modifying original attachment
            |--------------------------------------------------------------------------
            */

            $finalPdf = new \setasign\Fpdi\Fpdi();

            $finalPdf->SetAutoPageBreak(false);

            $totalPages = $finalPdf->setSourceFile($pdfSourcePath);

            for ($pageNo = 1; $pageNo <= $totalPages; $pageNo++) {

                $templateId = $finalPdf->importPage($pageNo);

                $pageSize = $finalPdf->getTemplateSize($templateId);

                $pageWidth = $pageSize['width'];
                $pageHeight = $pageSize['height'];

                $orientation = $pageWidth > $pageHeight ? 'L' : 'P';

                $finalPdf->AddPage(
                    $orientation,
                    [$pageWidth, $pageHeight]
                );

                $finalPdf->useTemplate(
                    $templateId,
                    0,
                    0,
                    $pageWidth,
                    $pageHeight
                );

                // Sirf us page par stamp hoga jahan Batch No. mila
                if (!empty($batchPositions[$pageNo])) {

                    $this->stampBatchNo(
                        $finalPdf,
                        $batchPositions[$pageNo],
                        $batchNo,
                        $pageWidth,
                        $pageHeight
                    );
                }
            }

            $output = $finalPdf->Output('S');

            if (empty($output)) {
                throw new \RuntimeException(
                    'Unable to generate attachment preview.'
                );
            }

            return response($output, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="attachment-preview.pdf"',
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            ]);

        } finally {

            // Temporary image PDF hi delete hoga; original attachment nahi
            if ($temporaryPdfPath && file_exists($temporaryPdfPath)) {
                @unlink($temporaryPdfPath);
            }
        }
    }

}
