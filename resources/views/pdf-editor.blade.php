<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure PDF Editor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.ckeditor.com/ckeditor5/40.0.0/classic/ckeditor.js"></script>
    <style>
        .ck-editor__editable_inline { min-height: 400px; }
    </style>
</head>
<body class="bg-gray-100 p-10">
    <div class="max-w-4xl mx-auto bg-white p-8 rounded shadow-md">
        <h1 class="text-2xl font-bold mb-6 text-gray-800">Generate Secure Image PDF</h1>
        <form action="{{ route('generate.pdf') }}" method="POST" target="_blank">
            @csrf
            <textarea name="content" id="editor">
                <h2>The History of Space</h2>
                <p>Humanity has always looked up at the stars with wonder.</p>
                <p>Key Milestones:</p>
                <ul>
                    <li>1957: Sputnik 1 Launch</li>
                    <li>1969: Apollo 11 Moon Landing</li>
                    <li>2020: SpaceX Crew Dragon</li>
                </ul>
            </textarea>
            <button type="submit" class="mt-4 w-full bg-blue-600 text-white font-bold py-2 px-4 rounded hover:bg-blue-700 transition">
                Generate Secure PDF
            </button>
        </form>
    </div>
    <script>
        ClassicEditor.create(document.querySelector('#editor'))
            .catch(error => console.error(error));
    </script>
</body>
</html>