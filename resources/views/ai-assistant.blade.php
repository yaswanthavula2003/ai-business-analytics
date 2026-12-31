
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AI Business Assistant</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .assistant-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .answer-box {
            background: #eef7ff;
            border-left: 5px solid #0d6efd;
            padding: 20px;
            border-radius: 8px;
            white-space: pre-wrap;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .question-example {
            cursor: pointer;
        }
    </style>

</head>

<body>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>AI Business Assistant</h2>

            <p class="text-muted mb-0">
                Ask questions about your business data
            </p>
        </div>

        <a href="{{ route('dashboard') }}"
           class="btn btn-outline-primary">
            Back to Dashboard
        </a>

    </div>


    <div class="assistant-card">

        <h5 class="mb-3">Select Dataset</h5>

        <form method="POST" action="{{ route('ai.ask') }}">

            @csrf

            <select name="dataset_id" class="form-select mb-4">

                <option value="">
                    All Datasets
                </option>

                @foreach($datasets as $dataset)

                    <option
                        value="{{ $dataset->id }}"
                        {{ (string) old('dataset_id', $datasetId ?? '') === (string) $dataset->id ? 'selected' : '' }}>

                        {{ $dataset->name }}

                    </option>

                @endforeach

            </select>


            <h5 class="mb-3">Ask Your Business Question</h5>

            <textarea
                name="question"
                class="form-control mb-3"
                rows="4"
                placeholder="Example: Which product generates the highest revenue?"
                required
                maxlength="1000">{{ old('question', $question ?? '') }}</textarea>


            <button type="submit" class="btn btn-primary">

                Ask AI

            </button>

        </form>


        @if($errors->any())

            <div class="alert alert-danger mt-4">

                {{ $errors->first() }}

            </div>

        @endif


        @if(session('error'))

            <div class="alert alert-danger mt-4">

                {{ session('error') }}

            </div>

        @endif


        @if(isset($answer) && $answer)

            <div class="mt-4">

                <h5>AI Answer</h5>

                <div class="answer-box">

                    {{ $answer }}

                </div>

            </div>

        @endif

    </div>


    <!-- SAMPLE QUESTIONS -->

    <div class="assistant-card mt-4">

        <h5 class="mb-3">
            Try These Questions
        </h5>

        <div class="d-flex flex-wrap gap-2">

            <button type="button"
                    class="btn btn-outline-secondary question-example"
                    data-question="What is my total revenue and profit?">
                Total Revenue and Profit
            </button>

            <button type="button"
                    class="btn btn-outline-secondary question-example"
                    data-question="Which product generates the highest revenue?">
                Highest Revenue Product
            </button>

            <button type="button"
                    class="btn btn-outline-secondary question-example"
                    data-question="Which category performs best?">
                Best Category
            </button>

            <button type="button"
                    class="btn btn-outline-secondary question-example"
                    data-question="Give me three recommendations to improve business performance.">
                Business Recommendations
            </button>

        </div>

    </div>

</div>


<script>

document.querySelectorAll('.question-example').forEach(function(button) {

    button.addEventListener('click', function() {

        document.querySelector('textarea[name="question"]').value =
            this.dataset.question;

        document.querySelector('textarea[name="question"]').focus();

    });

});

</script>

</body>
</html>
