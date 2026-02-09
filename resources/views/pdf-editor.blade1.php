<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF Content Editor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.ckeditor.com/ckeditor5/40.0.0/classic/ckeditor.js"></script>
    <style>
        /* Fix for CKEditor height */
        .ck-editor__editable_inline {
            min-height: 400px;
        }
    </style>
</head>
<body class="bg-gray-100 p-10">

    <div class="max-w-4xl mx-auto bg-white p-8 rounded shadow-md">
        <h1 class="text-2xl font-bold mb-6 text-gray-800">Generate Formatted PDF</h1>

        <form action="{{ route('generate.pdf') }}" method="POST" target="_blank">
            @csrf
            
            <div class="mb-4">
                <label for="editor" class="block text-sm font-medium text-gray-700 mb-2">
                    Content:
                </label>
                <textarea name="content" id="editor">
                    <h2>Welcome to the PDF Generator</h2>
                    <p>You can now use <b>bold text</b>, <i>italics</i>, and lists:</p>
                    <ul>
                        <li>Feature 1: HTML Support</li>
                        <li>Feature 2: Automatic Paging</li>
                        <li>Feature 3: Image Support</li>
                    </ul>
                    <p>Try pasting content from Wikipedia here!</p>
                </textarea>
            </div>

            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded hover:bg-blue-700 transition">
                Generate PDF
            </button>
        </form>
    </div>

    <script>
        ClassicEditor
            .create(document.querySelector('#editor'))
            .catch(error => {
                console.error(error);
            });
    </script>

</body>
</html>