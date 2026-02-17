<?php
date_default_timezone_set('Asia/Dhaka');
// Database connection
include 'db_connect.php';

// Get notices from database
$marquee_stmt = $conn->prepare("SELECT message FROM notices WHERE message IS NOT NULL AND message != '' ORDER BY created_at DESC LIMIT 3");
$marquee_stmt->execute();
$marquee_result = $marquee_stmt->get_result();

// Get YouTube URL from database
$youtube_stmt = $conn->prepare("SELECT youtube_url FROM notices WHERE youtube_url IS NOT NULL AND youtube_url != '' ORDER BY created_at DESC LIMIT 1");
$youtube_stmt->execute();
$youtube_result = $youtube_stmt->get_result();
$youtube_url = '';
if ($youtube_result && $youtube_result->num_rows > 0) {
    $youtube_row = $youtube_result->fetch_assoc();
    $youtube_url = $youtube_row['youtube_url'];
}

// Function to convert YouTube URL to embed URL
function getYouTubeEmbedUrl($url) {
    if (empty($url)) return '';
    
    $video_id = '';
    
    if (preg_match('/youtube\.com\/watch\?v=([a-zA-Z0-9_-]+)/', $url, $matches)) {
        $video_id = $matches[1];
    }
    elseif (preg_match('/youtu\.be\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
        $video_id = $matches[1];
    }
    elseif (preg_match('/youtube\.com\/embed\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
        $video_id = $matches[1];
    }
    
    if ($video_id) {
        return "https://www.youtube.com/embed/" . $video_id;
    }
    
    return '';
}

// Close prepared statements
$marquee_stmt->close();
$youtube_stmt->close();
?>

<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  
  <!-- Primary Meta Tags -->
  <title>Examination Control Office - Pabna University of Science and Technology</title>
  <meta name="title" content="Examination Control Office - PUST">
  <meta name="description" content="পাবনা বিজ্ঞান ও প্রযুক্তি বিশ্ববিদ্যালয়ের পরীক্ষা নিয়ন্ত্রণ দপ্তর। সনদপত্র, ট্রান্সক্রিপ্ট এবং একাডেমিক সার্টিফিকেট সংক্রান্ত সেবা।">
  <meta name="keywords" content="PUST, Pabna University, Examination Control, Certificate, Transcript, Academic Record">
  <meta name="robots" content="index, follow">
  <meta name="language" content="Bengali">
  <meta name="author" content="Examination Control Office, PUST">
  
  <!-- Open Graph / Facebook -->
  <meta property="og:type" content="website">
  <meta property="og:url" content="https://pust.ac.bd/">
  <meta property="og:title" content="Examination Control Office - PUST">
  <meta property="og:description" content="পাবনা বিজ্ঞান ও প্রযুক্তি বিশ্ববিদ্যালয়ের পরীক্ষা নিয়ন্ত্রণ দপ্তর">
  <meta property="og:image" content="assets/pust_logo.jpg">
  
  <!-- Favicons -->
  <link rel="icon" type="image/jpeg" href="assets/pust_logo.jpg">
  <link rel="apple-touch-icon" href="assets/pust_logo.jpg">
  
  <!-- Stylesheets -->
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&family=Noto+Serif+Bengali:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  
  <style>
    :root {
      --primary-color: #1e3a8a;
      --secondary-color: #3b82f6;
      --accent-color: #10b981;
      --danger-color: #ef4444;
      --warning-color: #f59e0b;
      --text-dark: #1f2937;
      --text-light: #6b7280;
      --background: #ffffff;
      --background-alt: #f9fafb;
      --border-color: #e5e7eb;
      --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
      --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
      --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
      --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Noto Serif Bengali', 'Hind Siliguri', 'Inter', sans-serif;
      line-height: 1.6;
      color: var(--text-dark);
      background: var(--background-alt);
    }

    /* Loading Screen */
    .loading {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: white;
      display: flex;
      justify-content: center;
      align-items: center;
      z-index: 9999;
      transition: opacity 0.5s ease;
    }

    .loading.hidden {
      opacity: 0;
      pointer-events: none;
    }

    .spinner {
      width: 50px;
      height: 50px;
      border: 4px solid var(--border-color);
      border-top-color: var(--primary-color);
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    /* Hero Section with Notice */
    .hero {
      padding: 1rem 2rem;
      text-align: center;
      background: var(--background);
      border-radius: 10px;
      margin: 1rem;
      box-shadow: var(--shadow-md);
      animation: fadeIn 0.5s ease;
    }

    .hero marquee {
      font-weight: 500;
      color: var(--danger-color);
      font-size: 1rem;
      margin: 0;
      padding: 0.8rem;
      background: linear-gradient(45deg, #fee2e2, #fef3c7);
      border-radius: 8px;
      border: 1px solid var(--border-color);
      line-height: 1.4;
    }

    /* Fee Structure Section */
    .fee-section {
      background: var(--background);
      padding: 3rem 2rem;
      margin: 2rem auto;
      max-width: 1200px;
      border-radius: 16px;
      box-shadow: var(--shadow-lg);
    }

    .fee-section h2 {
      text-align: center;
      font-size: 2.5rem;
      color: var(--primary-color);
      margin-bottom: 2rem;
      font-weight: 700;
    }

    .fee-table {
    width: 80%;
    margin: 2rem auto;
    border-collapse: collapse;
    display: table; /* ensures proper centering */
    }


    .fee-table thead {
      background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
      color: white;
    }

    .fee-table th,
    .fee-table td {
      padding: 1rem;
      text-align: center;
      border-bottom: 1px solid var(--border-color);
    }

    .fee-table th:nth-child(2),
    .fee-table td:nth-child(2) {
      text-align: left;
    }

    .fee-table tbody tr {
      transition: background 0.3s ease;
    }

    .fee-table tbody tr:hover {
      background: var(--background-alt);
    }

    .fee-table tbody tr:nth-child(even) {
      background: #f9fafb;
    }

    /* Instructions Section */
    .instructions-section {
      background: var(--background);
      padding: 3rem 2rem;
      margin: 2rem auto;
      max-width: 1200px;
      border-radius: 16px;
      box-shadow: var(--shadow-lg);
    }

    .instructions-section h2 {
      text-align: center;
      font-size: 2.5rem;
      color: var(--primary-color);
      margin-bottom: 2rem;
      font-weight: 700;
    }

    .instructions-box {
      background: #fffbeb;
      border-left: 4px solid var(--warning-color);
      padding: 2rem;
      border-radius: 8px;
      margin-bottom: 1.5rem;
    }

    .instructions-box h3 {
      color: var(--warning-color);
      margin-bottom: 1rem;
      font-size: 1.5rem;
    }

    .instructions-box ol {
      margin-left: 1.5rem;
      line-height: 1.8;
    }

    .instructions-box li {
      margin-bottom: 0.8rem;
      color: var(--text-dark);
    }

    /* Video Section */
    .video-section {
      text-align: center;
      margin: 3rem auto;
      max-width: 900px;
      padding: 2rem;
      background: var(--background);
      border-radius: 16px;
      box-shadow: var(--shadow-lg);
    }

    .video-section h2 {
      font-size: 2rem;
      margin-bottom: 2rem;
      color: var(--primary-color);
    }

    .video-container {
      position: relative;
      width: 100%;
      height: 0;
      padding-bottom: 56.25%;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: var(--shadow-md);
    }

    .video-container iframe {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      border: none;
      border-radius: 12px;
    }

    .no-video {
      padding: 3rem;
      text-align: center;
      color: var(--text-light);
      background: var(--background-alt);
      border-radius: 12px;
    }

    .no-video i {
      font-size: 3rem;
      margin-bottom: 1rem;
    }

    /* Animations */
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(15px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
      .hero {
        margin: 0.5rem;
        padding: 0.8rem 1rem;
      }

      .fee-section,
      .instructions-section {
        margin: 1rem 0.5rem;
        padding: 2rem 1rem;
      }

      .fee-section h2,
      .instructions-section h2 {
        font-size: 1.8rem;
      }

      .fee-table {
        font-size: 0.85rem;
      }

      .fee-table th,
      .fee-table td {
        padding: 0.6rem;
      }

      .instructions-box {
        padding: 1.5rem 1rem;
      }

      .video-section {
        margin: 1.5rem 0.5rem;
        padding: 1.5rem 1rem;
      }
    }

     footer {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            color: white;
            text-align: center;
            padding: 3rem 2rem;
            position: relative;
            overflow: hidden;
            margin-top: 40px;
        }

        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
        }

        footer p {
            font-size: 1rem;
            opacity: 0.8;
            margin-bottom: 0.5rem;
        }

    @media (max-width: 480px) {
      .fee-section h2,
      .instructions-section h2 {
        font-size: 1.5rem;
      }

      .fee-table {
        font-size: 0.75rem;
      }

      .fee-table th,
      .fee-table td {
        padding: 0.5rem 0.3rem;
      }
    }
  </style>
</head>
<body>
  <!-- Loading Screen -->
  <div class="loading" id="loading">
    <div class="spinner"></div>
  </div>

  <?php include 'header.php'; ?>

  <!-- Notice Marquee -->
  <section class="hero">
    <marquee behavior="scroll" direction="left" scrollamount="4">
      <?php
        if ($marquee_result && $marquee_result->num_rows > 0) {
          while ($row = $marquee_result->fetch_assoc()) {
            echo "📢 " . htmlspecialchars($row['message']) . " &nbsp;&nbsp;&nbsp;&nbsp;";
          }
        } else {
          echo "📢 স্বাগতম পাবনা বিজ্ঞান ও প্রযুক্তি বিশ্ববিদ্যালয়ের পরীক্ষা নিয়ন্ত্রণ দপ্তরে।";
        }
      ?>
    </marquee>
  </section>

  <!-- Fee Structure Section -->
  <section class="fee-section">
    <h2>💰 Fee Structure</h2>
    <div style="overflow-x: auto;">
      <table class="fee-table">
        <thead>
          <tr>
            <th>Serial No.</th>
            <th>Certificate Description</th>
            <th>Regular (BDT)</th>
            <th>Urgent (BDT)</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>1.</td>
            <td>Provisional Certificate</td>
            <td>500/-</td>
            <td>700/-</td>
          </tr>
          <tr>
            <td>2.</td>
            <td>Duplicate Provisional Certificate</td>
            <td>600/-</td>
            <td>800/-</td>
          </tr>
          <tr>
            <td>3.</td>
            <td>Triplicate Provisional Certificate</td>
            <td>1000/-</td>
            <td>1200/-</td>
          </tr>
          <tr>
            <td>4.</td>
            <td>Original Certificate</td>
            <td>1000/-</td>
            <td>1500/-</td>
          </tr>
          <tr>
            <td>5.</td>
            <td>Duplicate Original Certificate</td>
            <td>1200/-</td>
            <td>1700/-</td>
          </tr>
          <tr>
            <td>6.</td>
            <td>Triplicate Original Certificate</td>
            <td>1400/-</td>
            <td>1900/-</td>
          </tr>
          <tr>
            <td>7.</td>
            <td>Academic Transcript & Transcript of Academic Record</td>
            <td>400/-</td>
            <td>600/-</td>
          </tr>
          <tr>
            <td>8.</td>
            <td>Duplicate Academic Transcript</td>
            <td>600/-</td>
            <td>800/-</td>
          </tr>
          <tr>
            <td>9.</td>
            <td>Triplicate Academic Transcript</td>
            <td>800/-</td>
            <td>1000/-</td>
          </tr>
          <tr>
            <td>10.</td>
            <td>Grade Sheet (Per Semester)</td>
            <td>50/-</td>
            <td>-</td>
          </tr>
          <tr>
            <td>11.</td>
            <td>Duplicate Admit Card</td>
            <td>100/-</td>
            <td>200/-</td>
          </tr>
          <tr>
            <td>12.</td>
            <td>Correction Fee</td>
            <td>400/-</td>
            <td>600/-</td>
          </tr>
          <tr>
            <td>13.</td>
            <td>Marks Equivalence Certificate</td>
            <td>100/-</td>
            <td>-</td>
          </tr>
          <tr>
            <td>14.</td>
            <td>English Proficiency Certificate</td>
            <td>100/-</td>
            <td>-</td>
          </tr>
          <tr>
            <td>15.</td>
            <td>Migration Certificate (With Original Certificate)</td>
            <td>400/-</td>
            <td>-</td>
          </tr>
          <tr>
            <td>16.</td>
            <td>Migration Certificate (With Provisional Certificate)</td>
            <td>600/-</td>
            <td>-</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Instructions Section -->
  <section class="instructions-section">
    <h2>📋 নিয়মাবলী</h2>
    <div class="instructions-box">
      <h3>⚠️ গুরুত্বপূর্ণ নির্দেশনা</h3>
      <ol>
        <li>ফি-এর টাকা বিশ্ববিদ্যালয়ের অনুমোদিত ব্যাংকে মিসেলেনিয়াস রশিদে জমা দিতে হবে। বিশ্ববিদ্যালয়ের অনুকূলে ব্যাংক ড্রাফট এর মাধ্যমেও ফি জমা দেওয়া যাবে। জমাকৃত মিসেলেনিয়াস রশিদ/ড্রাফট আবেদন পত্রের সাথে সংযুক্ত করতে হবে।</li>
        
        <li>হাতে হাতে মূল সনদপত্র প্রদান করা হবে না। আবেদনকারী সরাসরি হাতে হাতে মূল সার্টিফিকেট নিতে চাইলে সংশ্লিষ্ট হল প্রভোস্ট/বিভাগীয় চেয়ারমান সত্যায়িত হিসেবে সুপারিশ ও স্পষ্ট মন্তব্য আবেদন পত্রে উল্লেখ থাকতে হবে।</li>
        
        <li>মূল সার্টিফিকেট গ্রহণের সময় প্রভিশনাল সার্টিফিকেট (ইতিপূর্বে না থাকলে) আবেদন পত্রের সাথে তা অবশ্যই জমা দিতে হবে। যদি কোন কারণে উক্ত সার্টিফিকেট হারিয়ে বা খোয়া গিয়ে থাকে, তবে সেই মর্মে থানার জিডির মূল কপি, পেপার কাটিং, প্রবেশপত্র বিশ্ববিদ্যালয়ের রেজিস্ট্রেশন কার্ড ও এস.এস.সি/সমমান সনদের ফটোকপি দাখিল করতে হবে।</li>
        
        <li>ডুপ্লিকেট সার্টিফিকেট গ্রহণের জন্য প্রয়োজনীয় ফি, জিডির মূলকপি ও পেপার কাটিং সহ এস.এস.সি/সমমান সনদের ফটোকপি সহ মূল পেপার, রেজিস্ট্রেশন কার্ড ও সর্বশেষ পরীক্ষার প্রবেশ পত্রের ফটোকপি আবেদন পত্রের সাথে সংযুক্ত করতে হবে।</li>
        
        <li>এস.এস.সি সার্টিফিকেট, বিশ্ববিদ্যালয়ের রেজিস্ট্রেশন কার্ড ও সর্বশেষ পরীক্ষার প্রবেশ পত্রের সত্যায়িত ফটোকপি এবং ক্লিয়ারেন্স সংশিষ্ট সকল দফতর/বিভাগ দরখাস্তের সাথে সংযুক্ত করতে হবে।</li>
      </ol>
    </div>
  </section>

  <!-- Video Section -->
  <?php 
  $embed_url = getYouTubeEmbedUrl($youtube_url);
  if (!empty($embed_url)): 
  ?>
  <section class="video-section">
    <h2>🎥 নির্দেশনা ভিডিও</h2>
    <div class="video-container">
      <iframe 
        src="<?= htmlspecialchars($embed_url) ?>" 
        title="Certificate Application Instructions" 
        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
        allowfullscreen
        loading="lazy">
      </iframe>
    </div>
  </section>
  <?php endif; ?>

  <?php include 'footer.php'; ?>

  <!-- JavaScript -->
  <script>
    // Loading Screen
    window.addEventListener('load', function() {
      setTimeout(() => {
        document.getElementById('loading').classList.add('hidden');
      }, 300);
    });

    if (document.readyState === 'complete') {
      document.getElementById('loading').classList.add('hidden');
    }

    // Smooth scrolling for navigation
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
          target.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
          });
        }
      });
    });

    // Intersection Observer for animations
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -30px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.style.animation = 'fadeInUp 0.6s ease forwards';
          entry.target.style.opacity = '1';
        }
      });
    }, observerOptions);

    // Observe all sections
    document.querySelectorAll('.fee-section, .instructions-section, .video-section').forEach(el => {
      el.style.opacity = '0';
      observer.observe(el);
    });

    // Add interactive effect to table rows
    document.querySelectorAll('.fee-table tbody tr').forEach(row => {
      row.addEventListener('click', function() {
        document.querySelectorAll('.fee-table tbody tr').forEach(r => {
          r.style.background = r.classList.contains('even') ? '#f9fafb' : 'white';
        });
        this.style.background = '#dbeafe';
      });
    });

    // Add scroll effect to navigation
    let lastScroll = 0;
    const nav = document.querySelector('nav');
    if (nav) {
      window.addEventListener('scroll', function() {
        const currentScroll = window.pageYOffset;
        
        if (currentScroll > 100) {
          nav.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1)';
        } else {
          nav.style.boxShadow = 'none';
        }
        
        lastScroll = currentScroll;
      });
    }

    // Add table responsive scroll indicator
    const tableWrapper = document.querySelector('.fee-table');
    if (tableWrapper && tableWrapper.scrollWidth > tableWrapper.clientWidth) {
      const scrollIndicator = document.createElement('div');
      scrollIndicator.innerHTML = '<i class="fas fa-arrow-right"></i> আরও দেখতে স্ক্রল করুন';
      scrollIndicator.style.cssText = 'text-align: center; padding: 10px; color: var(--text-light); font-size: 0.9rem;';
      tableWrapper.parentElement.insertBefore(scrollIndicator, tableWrapper.nextSibling);
      
      tableWrapper.addEventListener('scroll', function() {
        if (this.scrollLeft > 10) {
          scrollIndicator.style.display = 'none';
        } else {
          scrollIndicator.style.display = 'block';
        }
      });
    }

    // Marquee hover effect
    const marquee = document.querySelector('.hero marquee');
    if (marquee) {
      marquee.addEventListener('mouseenter', function() {
        this.stop();
      });
      
      marquee.addEventListener('mouseleave', function() {
        this.start();
      });
    }

    console.log('🎓 PUST Examination Control Office - Website loaded successfully');
  </script>
</body>
</html>