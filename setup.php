<?php
require_once 'includes/config.php';

// Create tables
$pdo->exec("
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    level INT DEFAULT 1,
    xp INT DEFAULT 0,
    avatar INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lessons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(60) DEFAULT 'fa-solid fa-book',
    color VARCHAR(30) DEFAULT '#667eea',
    order_num INT DEFAULT 0,
    language VARCHAR(20) DEFAULT 'javascript'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS challenges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lesson_id INT,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    instructions TEXT,
    starter_code TEXT,
    solution TEXT,
    expected_output TEXT,
    hint1 TEXT,
    hint2 TEXT,
    hint3 TEXT,
    xp_reward INT DEFAULT 10,
    order_num INT DEFAULT 0,
    FOREIGN KEY (lesson_id) REFERENCES lessons(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    challenge_id INT,
    completed TINYINT(1) DEFAULT 0,
    code_submitted TEXT,
    completed_at TIMESTAMP NULL,
    UNIQUE KEY unique_progress (user_id, challenge_id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (challenge_id) REFERENCES challenges(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS badges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    description VARCHAR(200),
    icon VARCHAR(60) DEFAULT 'fa-solid fa-trophy',
    color VARCHAR(20) DEFAULT '#ffd700',
    requirement_type VARCHAR(50),
    requirement_value INT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_badges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    badge_id INT,
    earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_badge (user_id, badge_id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (badge_id) REFERENCES badges(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// Fix existing column sizes if needed
try { $pdo->exec("ALTER TABLE badges MODIFY icon VARCHAR(60) DEFAULT 'fa-solid fa-trophy'"); } catch(Exception $e) {}
try { $pdo->exec("ALTER TABLE lessons MODIFY icon VARCHAR(60) DEFAULT 'fa-solid fa-book'"); } catch(Exception $e) {}

// Seed badges
$pdo->exec("DELETE FROM user_badges");
$pdo->exec("DELETE FROM badges");
$badges = [
    ['First Step',    'Complete your first challenge', 'fa-solid fa-seedling',      '#22c55e', 'challenges', 1],
    ['Quick Learner', 'Complete 5 challenges',         'fa-solid fa-bolt',           '#f59e0b', 'challenges', 5],
    ['Code Warrior',  'Complete 10 challenges',        'fa-solid fa-shield-halved',  '#f97316', 'challenges', 10],
    ['XP Hunter',     'Earn 100 XP',                   'fa-solid fa-gem',            '#a78bfa', 'xp',         100],
    ['Level Up!',     'Reach Level 3',                 'fa-solid fa-rocket',         '#38bdf8', 'level',      3],
    ['Half Way',      'Complete 15 challenges',        'fa-solid fa-bullseye',       '#fb7185', 'challenges', 15],
    ['Master Coder',  'Earn 500 XP',                   'fa-solid fa-crown',          '#fbbf24', 'xp',         500],
    ['Legend',        'Reach Level 7',                 'fa-solid fa-star',           '#e879f9', 'level',      7],
];
$stmt = $pdo->prepare("INSERT INTO badges (name, description, icon, color, requirement_type, requirement_value) VALUES (?,?,?,?,?,?)");
foreach ($badges as $b) $stmt->execute($b);

// Seed lessons
$pdo->exec("DELETE FROM challenges");
$pdo->exec("DELETE FROM lessons");

$lessons = [
    [1, 'JavaScript Basics', 'Learn the fundamentals of JavaScript — variables, data types, and your first program.', 'fa-brands fa-js',          '#f59e0b'],
    [2, 'Functions',         'Create reusable blocks of code with functions and learn how to pass data in and out.', 'fa-solid fa-cube',          '#3b82f6'],
    [3, 'Conditions',        'Make decisions in your code using if/else statements and comparison operators.',        'fa-solid fa-code-branch',   '#ef4444'],
    [4, 'Loops',             'Repeat actions efficiently using for and while loops.',                                 'fa-solid fa-rotate',        '#22c55e'],
    [5, 'Arrays',            'Store and work with collections of data using arrays.',                                 'fa-solid fa-list-ul',       '#a855f7'],
    [6, 'Objects',           'Group related data and functions together using JavaScript objects.',                   'fa-solid fa-layer-group',   '#f97316'],
];

$stmt = $pdo->prepare("INSERT INTO lessons (order_num, title, description, icon, color) VALUES (?,?,?,?,?)");
foreach ($lessons as $l) $stmt->execute($l);

// Seed challenges
$challenges = [
    // Lesson 1 - JS Basics
    [1, 1, 'Hello, World!',
        'Print a message to the console.',
        'Use <code>console.log()</code> to print <strong>"Hello, World!"</strong> to the output.',
        'console.log("Hello, World!");',
        'console.log("Hello, World!");',
        'Hello, World!',
        'console.log() prints text to the output.',
        'Put text inside quotes: console.log("your text")',
        'console.log("Hello, World!");',
        10
    ],
    [1, 2, 'Variables',
        'Store data using variables.',
        'Create a variable called <code>name</code> and set it to your name. Then print it using <code>console.log(name)</code>.',
        "let name = \"\";\nconsole.log(name);",
        "let name = \"Alice\";\nconsole.log(name);",
        'Alice',
        'Use let to declare a variable: let x = 5;',
        'Assign your name as a string (in quotes)',
        "let name = \"Alice\";\nconsole.log(name);",
        15
    ],
    [1, 3, 'Simple Math',
        'Do basic arithmetic in JavaScript.',
        'Create two variables <code>a = 10</code> and <code>b = 5</code>, then print their sum.',
        "let a = 10;\nlet b = 5;\nconsole.log(/* a + b */);",
        "let a = 10;\nlet b = 5;\nconsole.log(a + b);",
        '15',
        'Use + to add numbers together',
        'console.log(a + b) will print the sum',
        "let a = 10;\nlet b = 5;\nconsole.log(a + b);",
        15
    ],
    [1, 4, 'String Concatenation',
        'Combine strings together.',
        'Print <strong>"Hello, Alice!"</strong> by combining the word "Hello, " with the variable <code>name</code>.',
        "let name = \"Alice\";\nconsole.log(/* combine here */);",
        "let name = \"Alice\";\nconsole.log(\"Hello, \" + name + \"!\");",
        'Hello, Alice!',
        'You can join strings with the + operator',
        '"Hello, " + name joins the two strings',
        "let name = \"Alice\";\nconsole.log(\"Hello, \" + name + \"!\");",
        20
    ],
    // Lesson 2 - Functions
    [2, 1, 'Your First Function',
        'Create a function that prints a greeting.',
        'Define a function called <code>greet</code> that prints "Hello from a function!" and then call it.',
        "function greet() {\n  // your code here\n}\n\ngreet();",
        "function greet() {\n  console.log(\"Hello from a function!\");\n}\n\ngreet();",
        'Hello from a function!',
        'Use function keyword: function name() { }',
        'Put console.log() inside the function body',
        "function greet() {\n  console.log(\"Hello from a function!\");\n}\ngreet();",
        20
    ],
    [2, 2, 'Function Parameters',
        'Pass data into a function.',
        'Create a function <code>greetUser(name)</code> that prints "Hello, " + name + "!" and call it with "Bob".',
        "function greetUser(name) {\n  // print greeting\n}\n\ngreetUser(\"Bob\");",
        "function greetUser(name) {\n  console.log(\"Hello, \" + name + \"!\");\n}\n\ngreetUser(\"Bob\");",
        'Hello, Bob!',
        'Parameters go inside the () of the function',
        'Use the parameter name inside the function body',
        "function greetUser(name) {\n  console.log(\"Hello, \" + name + \"!\");\n}\ngreetUser(\"Bob\");",
        20
    ],
    [2, 3, 'Return Values',
        'Get a result back from a function.',
        'Create a function <code>add(a, b)</code> that returns the sum. Print the result of <code>add(4, 6)</code>.',
        "function add(a, b) {\n  // return the sum\n}\n\nconsole.log(add(4, 6));",
        "function add(a, b) {\n  return a + b;\n}\n\nconsole.log(add(4, 6));",
        '10',
        'Use the return keyword to send a value back',
        'return a + b; will give back the sum',
        "function add(a, b) {\n  return a + b;\n}\nconsole.log(add(4, 6));",
        25
    ],
    // Lesson 3 - Conditions
    [3, 1, 'If Statement',
        'Run code only when a condition is true.',
        'Print "You are an adult!" if <code>age</code> is 18 or more.',
        "let age = 20;\n\n// check the condition here",
        "let age = 20;\n\nif (age >= 18) {\n  console.log(\"You are an adult!\");\n}",
        'You are an adult!',
        'if (condition) { ... } runs when condition is true',
        'Use >= to check "greater than or equal to"',
        "let age = 20;\nif (age >= 18) {\n  console.log(\"You are an adult!\");\n}",
        20
    ],
    [3, 2, 'If/Else',
        'Handle both true and false conditions.',
        'Print "Pass" if score >= 60, otherwise print "Fail".',
        "let score = 75;\n\n// if/else here",
        "let score = 75;\n\nif (score >= 60) {\n  console.log(\"Pass\");\n} else {\n  console.log(\"Fail\");\n}",
        'Pass',
        'else { } runs when the condition is false',
        'if (score >= 60) { } else { }',
        "let score = 75;\nif (score >= 60) {\n  console.log(\"Pass\");\n} else {\n  console.log(\"Fail\");\n}",
        20
    ],
    [3, 3, 'Else If Chain',
        'Check multiple conditions.',
        'Print the grade: A (>=90), B (>=80), C (>=70), or F (below 70).',
        "let score = 85;\n\n// use if/else if/else",
        "let score = 85;\n\nif (score >= 90) {\n  console.log(\"A\");\n} else if (score >= 80) {\n  console.log(\"B\");\n} else if (score >= 70) {\n  console.log(\"C\");\n} else {\n  console.log(\"F\");\n}",
        'B',
        'Use else if to add more conditions',
        'Check from highest to lowest: >= 90, then >= 80...',
        "let score = 85;\nif(score>=90){console.log('A');}else if(score>=80){console.log('B');}else if(score>=70){console.log('C');}else{console.log('F');}",
        25
    ],
    // Lesson 4 - Loops
    [4, 1, 'For Loop',
        'Repeat code a fixed number of times.',
        'Print numbers 1 to 5 using a for loop.',
        "for (let i = 1; i <= 5; i++) {\n  // print i\n}",
        "for (let i = 1; i <= 5; i++) {\n  console.log(i);\n}",
        "1\n2\n3\n4\n5",
        'for (start; condition; step) { }',
        'console.log(i) inside the loop prints each number',
        "for (let i = 1; i <= 5; i++) {\n  console.log(i);\n}",
        20
    ],
    [4, 2, 'While Loop',
        'Repeat while a condition is true.',
        'Print "counting: 1" through "counting: 3" using a while loop.',
        "let count = 1;\n\nwhile (count <= 3) {\n  // print and increment\n}",
        "let count = 1;\n\nwhile (count <= 3) {\n  console.log(\"counting: \" + count);\n  count++;\n}",
        "counting: 1\ncounting: 2\ncounting: 3",
        'while (condition) keeps running as long as true',
        "count++ increases count by 1 each time",
        "let count = 1;\nwhile (count <= 3) {\n  console.log(\"counting: \" + count);\n  count++;\n}",
        20
    ],
    [4, 3, 'Loop Sum',
        'Use a loop to calculate a total.',
        'Calculate the sum of numbers 1 to 10 using a loop and print it.',
        "let sum = 0;\n\nfor (let i = 1; i <= 10; i++) {\n  // add i to sum\n}\n\nconsole.log(sum);",
        "let sum = 0;\n\nfor (let i = 1; i <= 10; i++) {\n  sum = sum + i;\n}\n\nconsole.log(sum);",
        '55',
        'Add i to sum inside the loop: sum = sum + i',
        'sum += i is shorthand for sum = sum + i',
        "let sum = 0;\nfor(let i=1;i<=10;i++){sum+=i;}\nconsole.log(sum);",
        25
    ],
    // Lesson 5 - Arrays
    [5, 1, 'Create an Array',
        'Store multiple values in one variable.',
        'Create an array called <code>fruits</code> with "apple", "banana", "cherry" and print it.',
        "let fruits = [];\n\nconsole.log(fruits);",
        "let fruits = [\"apple\", \"banana\", \"cherry\"];\n\nconsole.log(fruits);",
        'apple,banana,cherry',
        'Arrays use square brackets: [item1, item2, ...]',
        'Strings in arrays need quotes',
        "let fruits = [\"apple\", \"banana\", \"cherry\"];\nconsole.log(fruits);",
        20
    ],
    [5, 2, 'Access Array Items',
        'Get items from an array by index.',
        'Print the second item (index 1) from the fruits array.',
        "let fruits = [\"apple\", \"banana\", \"cherry\"];\n\nconsole.log(/* second item */);",
        "let fruits = [\"apple\", \"banana\", \"cherry\"];\n\nconsole.log(fruits[1]);",
        'banana',
        'Arrays start at index 0 — first item is fruits[0]',
        'Second item is fruits[1]',
        "let fruits = [\"apple\", \"banana\", \"cherry\"];\nconsole.log(fruits[1]);",
        20
    ],
    [5, 3, 'Array Length & Loop',
        'Loop through an array.',
        'Print each fruit in the array using a for loop.',
        "let fruits = [\"apple\", \"banana\", \"cherry\"];\n\nfor (let i = 0; i < fruits.length; i++) {\n  // print each fruit\n}",
        "let fruits = [\"apple\", \"banana\", \"cherry\"];\n\nfor (let i = 0; i < fruits.length; i++) {\n  console.log(fruits[i]);\n}",
        "apple\nbanana\ncherry",
        'fruits.length gives the number of items',
        'fruits[i] gets item at position i',
        "let fruits=[\"apple\",\"banana\",\"cherry\"];\nfor(let i=0;i<fruits.length;i++){console.log(fruits[i]);}",
        25
    ],
    // Lesson 6 - Objects
    [6, 1, 'Create an Object',
        'Store related data in an object.',
        'Create an object <code>person</code> with name "Alice" and age 25, then print the name.',
        "let person = {};\n\nconsole.log(/* person name */);",
        "let person = {\n  name: \"Alice\",\n  age: 25\n};\n\nconsole.log(person.name);",
        'Alice',
        'Objects use { key: value } pairs',
        'Access properties with dot notation: object.property',
        "let person = {name: \"Alice\", age: 25};\nconsole.log(person.name);",
        20
    ],
    [6, 2, 'Object Methods',
        'Add functions inside objects.',
        'Add a <code>greet</code> method to the person object that returns "Hi, I am Alice" and call it.',
        "let person = {\n  name: \"Alice\",\n  greet: function() {\n    // return greeting\n  }\n};\n\nconsole.log(person.greet());",
        "let person = {\n  name: \"Alice\",\n  greet: function() {\n    return \"Hi, I am \" + this.name;\n  }\n};\n\nconsole.log(person.greet());",
        'Hi, I am Alice',
        'Use this.name to reference the object\'s own property',
        'Return a string: return "Hi, I am " + this.name',
        "let person={name:\"Alice\",greet:function(){return\"Hi, I am \"+this.name;}};\nconsole.log(person.greet());",
        30
    ],
    [6, 3, 'Object Array',
        'Work with arrays of objects.',
        'Loop through the students array and print each student\'s name.',
        "let students = [\n  { name: \"Alice\", grade: \"A\" },\n  { name: \"Bob\", grade: \"B\" },\n  { name: \"Carol\", grade: \"A\" }\n];\n\n// loop and print names",
        "let students = [\n  { name: \"Alice\", grade: \"A\" },\n  { name: \"Bob\", grade: \"B\" },\n  { name: \"Carol\", grade: \"A\" }\n];\n\nfor (let i = 0; i < students.length; i++) {\n  console.log(students[i].name);\n}",
        "Alice\nBob\nCarol",
        'Each item in the array is an object',
        'students[i].name accesses the name of each student',
        "let students=[{name:\"Alice\"},{name:\"Bob\"},{name:\"Carol\"}];\nfor(let i=0;i<students.length;i++){console.log(students[i].name);}",
        30
    ],
];

$stmt = $pdo->prepare("INSERT INTO challenges (lesson_id, order_num, title, description, instructions, starter_code, solution, expected_output, hint1, hint2, hint3, xp_reward) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
foreach ($challenges as $c) $stmt->execute($c);

echo "<h2 style='font-family:sans-serif;color:green;'>✅ Database setup complete! <a href='index.php'>Go to Homepage</a></h2>";
?>
