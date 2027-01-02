    @extends('frontend.rcms.layout.main_rcms')
    @section('rcms_container')

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.12.9/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/axios/1.7.2/axios.min.js" integrity="sha512-JSCFHhKDilTRRXe9ak/FJ28dcpOJxzQaCd3Xg8MyF6XFjODhy/YMCM8HW0TFDckNHWUewW+kfvhin43hKtJxAw==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script>
        function openTab(tabName, ele) {
            let buttons = document.querySelector('.process-groups').children;
            let tables = document.querySelector('.process-tables-list').children;
            for (let element of Array.from(buttons)) {
                element.classList.remove('active');
            }
            ele.classList.add('active');
            for (let element of Array.from(tables)) {
                element.classList.remove('active');
                if (element.getAttribute('id') === tabName) {
                    element.classList.add('active');
                }
            }
        }
    </script>

    <!-- Styles -->
    <style>
        header .header_rcms_bottom {
            display: none;
        }
        .filter-bar {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
        }
        .filter-item label {
            margin-right: 10px;
        }
        .table-responsive {
            height: 100vh;
            overflow-x: scroll;
        }
        table {
            overflow: scroll;
        }
        .mt-1 {
            margin-top: 1rem;
        }
        .mb-2 {
            margin-bottom: 2rem;
        }
        .bg-white {
            background-color: white;
        }
        .d-flex {
            display: flex;
        }
        .flex-wrap {
            flex-wrap: wrap;
        }
        .align-items-center {
            align-items: center;
        }
        .flex-grow-2 {
            flex: 2;
        }
        .process-groups {
            display: flex;
            /* align-items: center;
            justify-content: space-between;
            gap: 10px; */
        }
        .process-groups > div {
            flex: 1;
            text-align: center;
            background-color: white;
        }
        .process-groups .scope-bar {
            display: flex;
            justify-content: flex-start;
        }
        .process-groups .scope-bar .print-btn {
            margin-left: 5px;
        }
    </style>

    <style>
            header .header_rcms_bottom {
                display: none;
            }
            .process-groups > div {
                flex: 1;
                text-align: center;
                background-color: white;
            }

            .process-groups .scope-bar {
                display: flex;
                justify-content: flex-start;
            }

            .mt-1 {
                margin-top: 1rem;
            }

            .mb-2 {
                margin-bottom: 2rem;
            }

            .bg-white {
                background-color: white;
            }

            .d-flex {
                display: flex;
            }

            .flex-wrap {
                flex-wrap: wrap;
            }

            .align-items-center {
                align-items: center;
            }

            .flex-grow-2 {
                flex: 2;
            }

            .filter-bar {
                width: 100%;
            }

            .filter-item {
                flex: 1;
                min-width: 150px;
                margin: 5px;
            }

            .form-control {
                width: 100%;
            }

            @media (max-width: 768px) {
                .filter-item {
                    flex: 1 1 100%;
                    margin: 5px 0;
                }
            }

            .process-groups .scope-bar .print-btn {
                margin-left: 5px;
            }

            .filter-sub {
                display: flex;
                gap: 16px;
                margin-left: 13px
            }
            .active{
                width: 100%;
        text-align: center;
        color: grey;

            }
            <style>


    .process-groups > div {
        flex: 1;
        text-align: center; 
        background-color: white;/* Center align text in each div */
    }

    .process-groups .scope-bar {
        display: flex;
        justify-content: flex-start;
    }

    .process-groups .scope-bar .print-btn {
        margin-left: 5px;
        
    }
    </style>

        </style>
        <style>
            .filter-bar {
                background-color: #f8f9fa;
                padding: 10px;
                border-radius: 5px;
            }

            .filter-item {
                display: flex;
                align-items: center;
                margin-right: 20px;
            }

            .table-responsive {
                height: 100vh;
                overflow-x: scroll;

            }

            .filter-item label {
                margin-right: 10px;
            }

            table {
                overflow: scroll
            }
        </style>
        <style>
    .mt-1 {
        margin-top: 1rem;
    }

    .mb-2 {
        margin-bottom: 2rem;
    }

    .bg-white {
        background-color: white;
    }

    .d-flex {
        display: flex;
    }

    .flex-wrap {
        flex-wrap: wrap;
    }

    .align-items-center {
        align-items: center;
    }

    .flex-grow-2 {
        flex: 2;
    }

    .filter-bar {
        width: 100%;
    }

    .filter-item {
        flex: 1;
        min-width: 150px;
        margin: 5px;
    }

    .form-control {
        width: 100%;
    }

    @media (max-width: 768px) {
        .filter-item {
            flex: 1 1 100%;
            margin: 5px 0;
        }
    }
    </style>

    <div id="rcms-desktop">
        <div class="process-groups">
            <div class="scope-bar">
                <button
                            type="button"
                            class="print-btn btn btn-primary"
                            onclick="openErrataPrint()"
                        >
                    <i class="fa fa-print"></i>
                    Print
                </button>  
            </div>
            <div class="active" onclick="openTab('internal-audit', this)">CAPA Log</div>
            <div class="third-div">Third Div Content</div>
        </div>
        <div class="main-content">
            <div class="container-fluid">
                <div class="process-tables-list">
                    <div class="process-table active" id="internal-audit">
                        <div class="mt-1 mb-2 bg-white" style="height: auto; padding: 10px;">
                            <div class="d-flex align-items-center">
                                <div class="flex-grow-2">
                                <div class="filter-bar d-flex flex-wrap justify-content-between">
                                        <div class="filter-item">
                                            <label for="initiator_group">Department</label>
                                            <select name="Initiator_Group" id="initiator_group" class="form-control">
                                                    <option value="">Select Record</option>

                                                    @foreach (Helpers::getLogsDepartments() as $key => $value)
                                                        <option value="{{ $value }}" {{ old('Initiator_Group') == $value ? 'selected' : '' }}>
                                                            {{ $value }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                        </div>

                                        <div class="filter-item">
                                            <label for="division_id">Division</label>
                                            <select class="custom-select form-control" id="division_id">
                                                <option value="">Select Records</option>
                                                <option value="1">Corporate</option>
                                                <option value="2">Plant</option>
                                            </select>
                                        </div>

                                        <div class="filter-item">
                                            <label for="date_from_capa">Date From</label>
                                            <input type="date" class="custom-select form-control" id="date_from_capa">
                                        </div>

                                        <div class="filter-item">
                                            <label for="date_to_capa">Date To</label>
                                            <input type="date" class="custom-select form-control" id="date_to_capa">
                                        </div>


                                        <div class="filter-item">
                                            <label for="dash_year">Year</label>
                                            <select id="dash_year" class="form-control">
                                                <option value="">All Years</option>
                                                @foreach (range((int) date('Y') + 1, 2026) as $yr)
                                                    <option value="{{ $yr }}">{{ $yr }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        
                                        
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="table-block">
                            <div class="table-responsive" style="height: 500px">
                                <table class="table table-bordered" style="width: 120%;">
                                    <thead>
                                        

                                        <tr>
                                                <th rowspan="2">Sr. No.</th>
                                                <th rowspan="2">Date of Initiation</th>
                                                <th rowspan="2">Record No.</th>
                                                <th  rowspan="2">CAPA Description</th>

                                                <th  rowspan="2">Initiator</th>
                                                <th  rowspan="2">Department Name</th>
    
                                                <th  rowspan="2">Division</th>
                                                <th  rowspan="2">Type of CAPA</th>
                                                <th rowspan="2" >Source Document no.</th>
                                                <th  rowspan="2">Due Date</th>
                                                <th  rowspan="2">Status</th>
                                            </tr>
                                    
                                    </thead>
                                    <tbody id="tableData">
                                        @include('frontend.forms.Logs.filterData.capa_data')
                                    </tbody>
                                </table>
                                <div style="margin-top: 10px; display: flex; justify-content: center;">
                                    <div class="spinner-border text-primary" role="status" id="spinner">
                                        <span class="sr-only">Loading...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Add more tabs as needed -->
                </div>
            </div>
        </div>
    </div>

    <script>
        VirtualSelect.init({
            ele: '#Facility, #Group, #Audit, #Auditee ,#capa_related_record ,#classRoom_training'
        });

        $('#spinner').hide();

    const filterData = {
        departmentCapa: null,
        division_idCapa: null,
        date_fromCapa: null,
        date_toCapa: null,
        capa_types: null,
        year:null,
    };

    $('#initiator_group').change(function () {
        filterData.departmentCapa = $(this).val();
        filterRecords();
    });

    $('#division_id').change(function () {
        filterData.division_idCapa = $(this).val();
        filterRecords();
    });

    $('#date_from_capa').change(function () {
        filterData.date_fromCapa = $(this).val();
        filterRecords();
    });

    $('#date_to_capa').change(function () {
        filterData.date_toCapa = $(this).val();
        filterRecords();
    });

    $('#dash_year').change(function() {

        filterData.year = $(this).val();

        filterRecords();

    }); 

    async function filterRecords() {

        $('#tableData').html('');
        $('#spinner').show();

        try {

            const postUrl = "{{ route('api.capa.filter') }}";

            const res = await axios.post(postUrl, filterData);

            if (res.data.status == 'ok') {
                $('#tableData').html(res.data.body);
            }

        } catch (err) {
            console.log(err.message);
        }

        $('#spinner').hide();
    }

    
    </script>



    <script>
            window.openErrataPrint = function () {

                const baseUrl = @json(
                    route(
                        'rcms.logs.print',
                        ['slug' => 'capa']
                    )
                );

                const params = new URLSearchParams();

                const department =
                    document.getElementById('initiator_group');

                const division =
                    document.getElementById('division_id');

                const dateFrom =
                    document.getElementById('date_from');

                const dateTo =
                    document.getElementById('date_to');

                const errorType =
                    document.getElementById('errorstab');

                if (department && department.value) {
                    params.append(
                        'department',
                        department.value
                    );
                }

                if (
                    division &&
                    division.value &&
                    division.value !== 'Null'
                ) {
                    params.append(
                        'division_id',
                        division.value
                    );
                }

                if (dateFrom && dateFrom.value) {
                    params.append(
                        'date_from',
                        dateFrom.value
                    );
                }

                if (dateTo && dateTo.value) {
                    params.append(
                        'date_to',
                        dateTo.value
                    );
                }

                if (
                    errorType &&
                    errorType.value &&
                    errorType.value !== 'null'
                ) {
                    params.append(
                        'error_type',
                        errorType.value
                    );
                }


                const year = document.getElementById('dash_year');
                if (year && year.value) {
                    params.append('year', year.value);
                }

                const printUrl =
                    params.toString()
                        ? baseUrl + '?' + params.toString()
                        : baseUrl;

                window.open(
                    printUrl,
                    '_blank'
                );
            };
        </script>
    @endsection


