-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2025 at 11:59 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `websys_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `AdminID` int(11) NOT NULL,
  `UserID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `computers`
--

CREATE TABLE `computers` (
  `ComputerID` int(11) NOT NULL,
  `PC_Name` varchar(50) NOT NULL,
  `LabID` int(11) NOT NULL,
  `Status` enum('Available','In Use','Maintenance','Offline') NOT NULL DEFAULT 'Available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `computers`
--

INSERT INTO `computers` (`ComputerID`, `PC_Name`, `LabID`, `Status`) VALUES
(1, 'PC-01', 1, 'Available'),
(2, 'PC-02', 1, 'Available'),
(4, 'PC-03', 1, 'Available'),
(5, 'PC-04', 1, 'Available'),
(6, 'PC-05', 1, 'Available'),
(7, 'PC-01', 2, 'Available'),
(8, 'PC-02', 2, 'Available'),
(9, 'PC-03', 2, 'Available'),
(10, 'PC-04', 2, 'Available'),
(11, 'PC-05', 2, 'Available'),
(12, 'PC-01', 3, 'Maintenance'),
(13, 'PC-02', 3, 'Available'),
(14, 'PC-03', 3, 'Available'),
(15, 'PC-04', 3, 'Available'),
(16, 'PC-05', 3, 'Available');

-- --------------------------------------------------------

--
-- Table structure for table `computer_labs`
--

CREATE TABLE `computer_labs` (
  `LabID` int(11) NOT NULL,
  `LabName` varchar(100) NOT NULL,
  `Status` enum('Available','Occupied','Maintenance') NOT NULL DEFAULT 'Available',
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `computer_labs`
--

INSERT INTO `computer_labs` (`LabID`, `LabName`, `Status`, `CreatedAt`) VALUES
(1, 'Computer Lab 1', 'Available', '2025-12-08 16:54:35'),
(2, 'Computer Lab 2', 'Available', '2025-12-08 18:40:57'),
(3, 'Computer Lab 3', 'Available', '2025-12-09 03:44:58');

-- --------------------------------------------------------

--
-- Table structure for table `computer_reports`
--

CREATE TABLE `computer_reports` (
  `ReportID` int(11) NOT NULL,
  `ComputerID` int(11) NOT NULL,
  `TeacherID` int(11) NOT NULL,
  `IssueType` varchar(100) NOT NULL,
  `Description` text NOT NULL,
  `Status` enum('Pending','In Progress','Resolved','Closed') DEFAULT 'Pending',
  `ReportDate` datetime NOT NULL,
  `ResolvedDate` datetime DEFAULT NULL,
  `AdminNotes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `computer_reports`
--

INSERT INTO `computer_reports` (`ReportID`, `ComputerID`, `TeacherID`, `IssueType`, `Description`, `Status`, `ReportDate`, `ResolvedDate`, `AdminNotes`) VALUES
(1, 4, 2, 'Slow performance', 'N/A', 'Pending', '2025-12-09 00:00:00', NULL, NULL),
(2, 12, 1, 'Not working', 'N/A', 'Pending', '2025-12-09 00:00:00', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

CREATE TABLE `enrollments` (
  `EnrollmentID` int(11) NOT NULL,
  `StudentID` int(11) NOT NULL,
  `SessionID` int(11) NOT NULL,
  `EnrollmentDate` datetime NOT NULL,
  `Status` enum('Active','Cancelled','Completed') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enrollments`
--

INSERT INTO `enrollments` (`EnrollmentID`, `StudentID`, `SessionID`, `EnrollmentDate`, `Status`) VALUES
(1, 1, 1, '2025-12-09 10:25:18', 'Active'),
(3, 1, 4, '2025-12-09 11:49:54', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `lab_reports`
--

CREATE TABLE `lab_reports` (
  `id` bigint(20) NOT NULL,
  `pc_unit` varchar(100) NOT NULL,
  `lab_room` varchar(100) NOT NULL,
  `problem` text NOT NULL,
  `reported_by` varchar(100) DEFAULT NULL,
  `date_reported` date DEFAULT NULL,
  `time_reported` time DEFAULT NULL,
  `status` varchar(100) DEFAULT 'Under Maintenance'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `SessionID` int(11) NOT NULL,
  `TeacherID` int(11) DEFAULT NULL,
  `LabID` int(11) NOT NULL,
  `Date` date NOT NULL,
  `StartTime` time NOT NULL,
  `EndTime` time NOT NULL,
  `Subject` varchar(100) NOT NULL,
  `Status` enum('Active','Completed','Cancelled') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`SessionID`, `TeacherID`, `LabID`, `Date`, `StartTime`, `EndTime`, `Subject`, `Status`) VALUES
(1, 2, 1, '2025-12-13', '07:00:00', '10:00:00', 'Web System and Technologies', 'Active'),
(2, 2, 2, '2025-12-15', '10:00:00', '13:00:00', 'COMNET', 'Active'),
(4, 1, 3, '2025-12-16', '07:00:00', '10:00:00', 'SAD', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `session_students`
--

CREATE TABLE `session_students` (
  `id` bigint(20) NOT NULL,
  `session_id` bigint(20) NOT NULL,
  `student_name` varchar(255) NOT NULL,
  `student_id` varchar(100) DEFAULT NULL,
  `status` enum('present','absent') NOT NULL DEFAULT 'absent'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `StudentID` int(11) NOT NULL,
  `UserID` int(11) NOT NULL,
  `FullName` varchar(100) NOT NULL,
  `SR_Code` varchar(50) DEFAULT NULL,
  `My_Session` int(11) DEFAULT NULL,
  `Selected_Computer` int(11) DEFAULT NULL,
  `LoginTime` datetime DEFAULT NULL,
  `LogoutTime` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`StudentID`, `UserID`, `FullName`, `SR_Code`, `My_Session`, `Selected_Computer`, `LoginTime`, `LogoutTime`) VALUES
(1, 3, 'JANE, FERMO', '23-04697', 4, 12, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `TeacherID` int(11) NOT NULL,
  `UserID` int(11) NOT NULL,
  `FullName` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`TeacherID`, `UserID`, `FullName`) VALUES
(1, 5, 'CASTRO, ROSE'),
(2, 6, 'SANA, AEROLLE');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_sessions`
--

CREATE TABLE `teacher_sessions` (
  `id` bigint(20) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `date` date NOT NULL,
  `lab` varchar(100) NOT NULL,
  `time_in` time NOT NULL,
  `time_out` time NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'active',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `UserID` int(11) NOT NULL,
  `FullName` varchar(100) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `Role` enum('Student','Teacher','Admin') NOT NULL DEFAULT 'Student',
  `SRCode` varchar(50) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`UserID`, `FullName`, `Username`, `Password`, `Role`, `SRCode`, `CreatedAt`) VALUES
(3, 'JANE, FERMO', 'janefermo', '$2y$10$QSrnYgMHv9JcMShJUJh2FuFuQxxjVu71Gq2QxYqz2jQMSwdocw5jW', 'Student', '23-04697', '2025-12-08 16:00:11'),
(4, 'Administrator', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', NULL, '2025-12-08 16:38:38'),
(5, 'CASTRO, ROSE', 'rosecastro', '$2y$10$lsPbYjCMlHhUyY2z4lQOt.Rgi0S9aFT6oOHybnyhlUPUPjZZZ8ftm', 'Teacher', NULL, '2025-12-08 18:39:38'),
(6, 'SANA, AEROLLE', 'aerollesana', '$2y$10$bbzMuHcs8NM/LlTFbPGXRu/zqr0yV6ZUjpFcobndXUHnd4MX1L3vO', 'Teacher', NULL, '2025-12-08 18:53:13');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`AdminID`),
  ADD UNIQUE KEY `UserID` (`UserID`);

--
-- Indexes for table `computers`
--
ALTER TABLE `computers`
  ADD PRIMARY KEY (`ComputerID`),
  ADD KEY `LabID` (`LabID`);

--
-- Indexes for table `computer_labs`
--
ALTER TABLE `computer_labs`
  ADD PRIMARY KEY (`LabID`);

--
-- Indexes for table `computer_reports`
--
ALTER TABLE `computer_reports`
  ADD PRIMARY KEY (`ReportID`),
  ADD KEY `ComputerID` (`ComputerID`),
  ADD KEY `TeacherID` (`TeacherID`);

--
-- Indexes for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`EnrollmentID`),
  ADD UNIQUE KEY `unique_enrollment` (`StudentID`,`SessionID`),
  ADD KEY `SessionID` (`SessionID`);

--
-- Indexes for table `lab_reports`
--
ALTER TABLE `lab_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`SessionID`),
  ADD KEY `TeacherID` (`TeacherID`),
  ADD KEY `LabID` (`LabID`);

--
-- Indexes for table `session_students`
--
ALTER TABLE `session_students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `session_id` (`session_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`StudentID`),
  ADD UNIQUE KEY `UserID` (`UserID`),
  ADD KEY `fk_student_session` (`My_Session`),
  ADD KEY `idx_selected_computer` (`Selected_Computer`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`TeacherID`),
  ADD UNIQUE KEY `UserID` (`UserID`);

--
-- Indexes for table `teacher_sessions`
--
ALTER TABLE `teacher_sessions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `AdminID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `computers`
--
ALTER TABLE `computers`
  MODIFY `ComputerID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `computer_labs`
--
ALTER TABLE `computer_labs`
  MODIFY `LabID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `computer_reports`
--
ALTER TABLE `computer_reports`
  MODIFY `ReportID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `EnrollmentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `lab_reports`
--
ALTER TABLE `lab_reports`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sessions`
--
ALTER TABLE `sessions`
  MODIFY `SessionID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `session_students`
--
ALTER TABLE `session_students`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `StudentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `TeacherID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `teacher_sessions`
--
ALTER TABLE `teacher_sessions`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `admin_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`) ON DELETE CASCADE;

--
-- Constraints for table `computers`
--
ALTER TABLE `computers`
  ADD CONSTRAINT `computers_ibfk_1` FOREIGN KEY (`LabID`) REFERENCES `computer_labs` (`LabID`) ON DELETE CASCADE;

--
-- Constraints for table `computer_reports`
--
ALTER TABLE `computer_reports`
  ADD CONSTRAINT `computer_reports_ibfk_1` FOREIGN KEY (`ComputerID`) REFERENCES `computers` (`ComputerID`) ON DELETE CASCADE,
  ADD CONSTRAINT `computer_reports_ibfk_2` FOREIGN KEY (`TeacherID`) REFERENCES `teachers` (`TeacherID`) ON DELETE CASCADE;

--
-- Constraints for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`StudentID`) REFERENCES `students` (`StudentID`) ON DELETE CASCADE,
  ADD CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`SessionID`) REFERENCES `sessions` (`SessionID`) ON DELETE CASCADE;

--
-- Constraints for table `session_students`
--
ALTER TABLE `session_students`
  ADD CONSTRAINT `session_students_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `teacher_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `fk_student_session` FOREIGN KEY (`My_Session`) REFERENCES `sessions` (`SessionID`) ON DELETE SET NULL,
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_2` FOREIGN KEY (`Selected_Computer`) REFERENCES `computers` (`ComputerID`) ON DELETE SET NULL;

--
-- Constraints for table `teachers`
--
ALTER TABLE `teachers`
  ADD CONSTRAINT `teachers_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
