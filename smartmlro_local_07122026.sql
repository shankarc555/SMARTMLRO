-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 07, 2026 at 01:55 AM
-- Server version: 9.6.0
-- PHP Version: 8.4.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `smartmlro_local`
--

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `case_escalation_alerts`
--

CREATE TABLE `case_escalation_alerts` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `case_id` bigint UNSIGNED NOT NULL,
  `recipient_id` bigint UNSIGNED NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `case_workflow_stage_alerts`
--

CREATE TABLE `case_workflow_stage_alerts` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `case_id` bigint UNSIGNED NOT NULL,
  `stage_id` bigint UNSIGNED NOT NULL,
  `recipient_id` bigint UNSIGNED NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `compliance_cases`
--

CREATE TABLE `compliance_cases` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `screening_match_id` bigint UNSIGNED DEFAULT NULL,
  `case_reference` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `case_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `priority` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'standard',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `assigned_to` bigint UNSIGNED DEFAULT NULL,
  `opened_by` bigint UNSIGNED DEFAULT NULL,
  `final_decision` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `decision_notes` text COLLATE utf8mb4_unicode_ci,
  `decided_by` bigint UNSIGNED DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `due_at` timestamp NULL DEFAULT NULL,
  `escalation_due_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `compliance_case_audit_logs`
--

CREATE TABLE `compliance_case_audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `case_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metadata` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `compliance_case_copilot_drafts`
--

CREATE TABLE `compliance_case_copilot_drafts` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `case_id` bigint UNSIGNED NOT NULL,
  `provider_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider_version` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `context_snapshot` json NOT NULL,
  `draft_summary` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'generated',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `reviewed_by` bigint UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `compliance_case_notes`
--

CREATE TABLE `compliance_case_notes` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `case_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `note_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'investigation',
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `compliance_case_workflow_stages`
--

CREATE TABLE `compliance_case_workflow_stages` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `case_id` bigint UNSIGNED NOT NULL,
  `step_order` tinyint UNSIGNED NOT NULL,
  `title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `assigned_to` bigint UNSIGNED DEFAULT NULL,
  `target_hours` smallint UNSIGNED DEFAULT NULL,
  `due_at` timestamp NULL DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `completed_by` bigint UNSIGNED DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `compliance_governance_audit_logs`
--

CREATE TABLE `compliance_governance_audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `subject_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `compliance_governance_audit_logs`
--

INSERT INTO `compliance_governance_audit_logs` (`id`, `organization_id`, `subject_type`, `subject_id`, `user_id`, `action`, `metadata`, `created_at`) VALUES
(1, 1, 'member', 2, NULL, 'organization_member_mlro_recovered', '{\"actor\": \"local console recovery command\", \"after_role\": \"mlro\", \"before_role\": \"organization_admin\"}', '2026-12-05 11:04:58'),
(2, 1, 'provider_consent', 1, 2, 'provider_consent_approved', '{\"service\": \"screening\", \"scope_hash\": \"08c43e3898c794644234ab48ad00023e07144fc951fbbd3a8f923f10252d4023\", \"provider_key\": \"opensanctions\", \"provider_version\": \"match-default-v1\"}', '2026-12-05 16:36:16'),
(3, 1, 'provider_consent', 1, 2, 'provider_consent_replaced', '{\"service\": \"screening\", \"scope_hash\": \"08c43e3898c794644234ab48ad00023e07144fc951fbbd3a8f923f10252d4023\", \"provider_key\": \"opensanctions\", \"provider_version\": \"match-default-v1\"}', '2026-12-05 17:26:04'),
(4, 1, 'provider_consent', 2, 2, 'provider_consent_approved', '{\"service\": \"screening\", \"scope_hash\": \"0b6c799450e12881f70d6283520ce5e62de18e187f58cf6c1b85584e05f51367\", \"provider_key\": \"opensanctions\", \"provider_version\": \"match-default-v2\"}', '2026-12-05 17:26:04');

-- --------------------------------------------------------

--
-- Table structure for table `compliance_obligations`
--

CREATE TABLE `compliance_obligations` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `policy_id` bigint UNSIGNED DEFAULT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `framework` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_started',
  `owner_id` bigint UNSIGNED DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `evidence_notes` text COLLATE utf8mb4_unicode_ci,
  `completed_by` bigint UNSIGNED DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `compliance_policies`
--

CREATE TABLE `compliance_policies` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `policy_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` int UNSIGNED NOT NULL DEFAULT '1',
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `owner_id` bigint UNSIGNED DEFAULT NULL,
  `effective_date` date DEFAULT NULL,
  `review_due_at` date DEFAULT NULL,
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `compliance_report_templates`
--

CREATE TABLE `compliance_report_templates` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `regulator` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `framework` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int UNSIGNED NOT NULL,
  `fields` json NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kyc_customers`
--

CREATE TABLE `kyc_customers` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `customer_reference` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `legal_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `given_name` text COLLATE utf8mb4_unicode_ci,
  `middle_name` text COLLATE utf8mb4_unicode_ci,
  `family_name` text COLLATE utf8mb4_unicode_ci,
  `trading_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `incorporation_date` date DEFAULT NULL,
  `nationality` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country_of_incorporation` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_document_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_number` text COLLATE utf8mb4_unicode_ci,
  `id_expiry_date` date DEFAULT NULL,
  `kyc_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `risk_rating` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `next_review_due_at` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `assigned_to` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kyc_customers`
--

INSERT INTO `kyc_customers` (`id`, `organization_id`, `customer_reference`, `customer_type`, `legal_name`, `given_name`, `middle_name`, `family_name`, `trading_name`, `date_of_birth`, `incorporation_date`, `nationality`, `country_of_incorporation`, `email`, `phone`, `id_document_type`, `id_number`, `id_expiry_date`, `kyc_status`, `risk_rating`, `next_review_due_at`, `notes`, `created_by`, `assigned_to`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'KYC-NQTIIAPOT3', 'individual', 'V. Senthil Balaji', NULL, NULL, NULL, NULL, '1992-04-18', NULL, 'Indian', NULL, 'arjun.raghavan.test@example.com', '9876543210', 'other', 'eyJpdiI6IkVaTkRLRlJvSVRxQml0L2F5UnpHT0E9PSIsInZhbHVlIjoiWjV1VFhvODFKdjAvRnhMR1ZLbXRQdz09IiwibWFjIjoiN2U3MWFkZGRlZmQzZWJhNDE0Y2U2MWU3YzYyODdmNTdiMDFmNjNiZmIwYmUzMDhkNDhlNWU5MjczOWZjMTE2NCIsInRhZyI6IiJ9', '2027-01-31', 'in_review', 'pending', NULL, NULL, 2, NULL, '2026-12-05 04:52:37', '2026-12-05 11:10:51', NULL),
(2, 1, 'KYC-YWQDBI6UE1', 'individual', 'Yevgeny Prigozhin', NULL, NULL, NULL, NULL, '1980-01-12', NULL, 'Russia', NULL, 'Yevgeny.Prigozhin@example.com', '+9876543211', NULL, NULL, NULL, 'in_review', 'pending', NULL, NULL, 2, NULL, '2026-12-05 11:27:49', '2026-12-05 11:58:32', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `kyc_customer_audit_logs`
--

CREATE TABLE `kyc_customer_audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metadata` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kyc_customer_audit_logs`
--

INSERT INTO `kyc_customer_audit_logs` (`id`, `organization_id`, `customer_id`, `user_id`, `action`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 1, 2, 'customer_profile_updated', '{\"changed_fields\": [\"legal_name\"]}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 16:40:30'),
(2, 1, 2, 2, 'customer_record_created', '{\"changed_fields\": [\"customer_type\", \"legal_name\", \"trading_name\", \"date_of_birth\", \"incorporation_date\", \"nationality\", \"country_of_incorporation\", \"email\", \"phone\", \"id_document_type\", \"id_number\", \"id_expiry_date\", \"notes\"]}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 16:57:49'),
(3, 1, 2, 2, 'customer_profile_updated', '{\"changed_fields\": [\"nationality\"]}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:13:05');

-- --------------------------------------------------------

--
-- Table structure for table `kyc_customer_documents`
--

CREATE TABLE `kyc_customer_documents` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `kyc_customer_id` bigint UNSIGNED NOT NULL,
  `uploaded_by` bigint UNSIGNED DEFAULT NULL,
  `verified_by` bigint UNSIGNED DEFAULT NULL,
  `document_category` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_filename` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `storage_path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` bigint UNSIGNED NOT NULL,
  `sha256_checksum` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `encryption_version` smallint UNSIGNED NOT NULL DEFAULT '0',
  `verification_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `verified_at` timestamp NULL DEFAULT NULL,
  `verification_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kyc_customer_documents`
--

INSERT INTO `kyc_customer_documents` (`id`, `organization_id`, `kyc_customer_id`, `uploaded_by`, `verified_by`, `document_category`, `original_filename`, `stored_filename`, `storage_path`, `mime_type`, `file_size`, `sha256_checksum`, `encryption_version`, `verification_status`, `verified_at`, `verification_notes`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 1, 2, 2, 'passport', 'Sankar_Chandrasekaran_Resume_v13_12.2026.pdf', '584fca1c-b2bf-411b-8e77-81b8b0007f05.enc', 'kyc/1/1/584fca1c-b2bf-411b-8e77-81b8b0007f05.enc', 'application/pdf', 44507, '952e55492ee61932617d7afc68ecb688d87b149b9e135529ac7bd65c879e9c0c', 1, 'verified', '2026-12-05 11:59:42', NULL, '2026-12-05 04:52:52', '2026-12-05 11:59:42', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `kyc_customer_drafts`
--

CREATE TABLE `kyc_customer_drafts` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `public_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kyc_customer_imports`
--

CREATE TABLE `kyc_customer_imports` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `confirmed_by` bigint UNSIGNED DEFAULT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staged',
  `file_type` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `storage_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `column_mapping` json DEFAULT NULL,
  `total_rows` int UNSIGNED NOT NULL DEFAULT '0',
  `processed_rows` int UNSIGNED NOT NULL DEFAULT '0',
  `imported_rows` int UNSIGNED NOT NULL DEFAULT '0',
  `failed_rows` int UNSIGNED NOT NULL DEFAULT '0',
  `row_errors` json DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `processing_started_at` timestamp NULL DEFAULT NULL,
  `processing_error` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kyc_customer_review_logs`
--

CREATE TABLE `kyc_customer_review_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rationale` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kyc_customer_review_logs`
--

INSERT INTO `kyc_customer_review_logs` (`id`, `organization_id`, `customer_id`, `user_id`, `action`, `from_status`, `to_status`, `rationale`, `created_at`) VALUES
(1, 1, 1, 2, 'review_started', 'pending', 'in_review', NULL, '2026-12-05 16:36:43'),
(2, 1, 1, 2, 'reopened_after_profile_update', 'in_review', 'pending', NULL, '2026-12-05 16:40:30'),
(3, 1, 1, 2, 'review_started', 'pending', 'in_review', NULL, '2026-12-05 16:40:51'),
(4, 1, 2, 2, 'customer_record_created', NULL, 'pending', NULL, '2026-12-05 16:57:49'),
(5, 1, 2, 2, 'review_started', 'pending', 'in_review', NULL, '2026-12-05 17:00:28'),
(6, 1, 2, 2, 'mlro_changes_requested', 'in_review', 'changes_requested', 'eyJpdiI6ImtBbVN4MG5nTUZtS01KRVJBdGR1SkE9PSIsInZhbHVlIjoiR2M3Yjd4Rm1XZkZLbUpSNVhOL29XMk5DeVRKRDN2d2tDeWJoU3NaRkgvND0iLCJtYWMiOiI2NDI2ZDg1YTc4NGUyNWQ0ZTFlZWJiZDhlZWI2NzUzNDg3MGU0NWZkNzRlZWEwZTM1NWIyM2VmMjdjODkyNTljIiwidGFnIjoiIn0=', '2026-12-05 17:00:50'),
(7, 1, 2, 2, 'review_started', 'changes_requested', 'in_review', NULL, '2026-12-05 17:10:11'),
(8, 1, 2, 2, 'reopened_after_profile_update', 'in_review', 'pending', NULL, '2026-12-05 17:13:05'),
(9, 1, 2, 2, 'review_started', 'pending', 'in_review', NULL, '2026-12-05 17:28:32');

-- --------------------------------------------------------

--
-- Table structure for table `kyc_document_audit_logs`
--

CREATE TABLE `kyc_document_audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `document_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metadata` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kyc_document_audit_logs`
--

INSERT INTO `kyc_document_audit_logs` (`id`, `organization_id`, `document_id`, `user_id`, `action`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 1, 2, 'uploaded', '{\"category\": \"passport\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 10:22:52'),
(2, 1, 1, 2, 'verified', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:29:42');

-- --------------------------------------------------------

--
-- Table structure for table `kyc_edd_tasks`
--

CREATE TABLE `kyc_edd_tasks` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `assessment_id` bigint UNSIGNED NOT NULL,
  `category` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `due_date` date DEFAULT NULL,
  `evidence_notes` text COLLATE utf8mb4_unicode_ci,
  `evidence_document_id` bigint UNSIGNED DEFAULT NULL,
  `assigned_to` bigint UNSIGNED DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kyc_ownership_audit_logs`
--

CREATE TABLE `kyc_ownership_audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `relationship_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metadata` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kyc_ownership_relationships`
--

CREATE TABLE `kyc_ownership_relationships` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `owned_customer_id` bigint UNSIGNED NOT NULL,
  `owner_customer_id` bigint UNSIGNED NOT NULL,
  `relationship_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ownership_percentage` decimal(7,4) DEFAULT NULL,
  `control_description` text COLLATE utf8mb4_unicode_ci,
  `evidence_document_id` bigint UNSIGNED DEFAULT NULL,
  `verification_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `verification_notes` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `reviewed_by` bigint UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kyc_risk_assessments`
--

CREATE TABLE `kyc_risk_assessments` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `version` int UNSIGNED NOT NULL,
  `methodology_version` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'structured-v1',
  `proposed_rating` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `risk_score` decimal(5,2) DEFAULT NULL,
  `final_rating` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `factors` json NOT NULL,
  `rationale` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_mlro',
  `review_notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `reviewed_by` bigint UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kyc_risk_assessments`
--

INSERT INTO `kyc_risk_assessments` (`id`, `organization_id`, `customer_id`, `version`, `methodology_version`, `proposed_rating`, `risk_score`, `final_rating`, `factors`, `rationale`, `status`, `review_notes`, `created_by`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 1, 'org-v1', 'high', 90.00, NULL, '{\"customer_profile\": {\"notes\": null, \"rating\": \"high\"}, \"delivery_channel\": {\"notes\": null, \"rating\": \"medium\"}, \"products_services\": {\"notes\": null, \"rating\": \"medium\"}, \"geographic_exposure\": {\"notes\": null, \"rating\": \"high\"}, \"transaction_profile\": {\"notes\": null, \"rating\": \"high\"}, \"_methodology_snapshot\": {\"version\": 1, \"thresholds\": {\"low_max\": 25, \"high_max\": 100, \"medium_max\": 50}, \"rating_points\": {\"low\": 0, \"high\": 100, \"medium\": 50}, \"factor_weights\": {\"customer_profile\": \"20\", \"delivery_channel\": \"10\", \"products_services\": \"10\", \"geographic_exposure\": \"20\", \"transaction_profile\": \"30\", \"ownership_transparency\": \"10\"}}, \"ownership_transparency\": {\"notes\": null, \"rating\": \"high\"}}', 'High Risk', 'not_approved', 'EDD Required', 2, 2, '2026-12-05 12:01:36', '2026-12-05 12:00:17', '2026-12-05 12:01:36');

-- --------------------------------------------------------

--
-- Table structure for table `kyc_risk_audit_logs`
--

CREATE TABLE `kyc_risk_audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `assessment_id` bigint UNSIGNED NOT NULL,
  `edd_task_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metadata` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kyc_risk_audit_logs`
--

INSERT INTO `kyc_risk_audit_logs` (`id`, `organization_id`, `assessment_id`, `edd_task_id`, `user_id`, `action`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 1, NULL, 2, 'submitted', '{\"version\": 1, \"risk_score\": \"90.00\", \"proposed_rating\": \"high\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:30:17'),
(2, 1, 1, NULL, 2, 'not_approved', '{\"final_rating\": \"very_high\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:31:36');

-- --------------------------------------------------------

--
-- Table structure for table `kyc_risk_methodologies`
--

CREATE TABLE `kyc_risk_methodologies` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `version` int UNSIGNED NOT NULL,
  `factor_weights` json NOT NULL,
  `low_max` decimal(5,2) NOT NULL,
  `medium_max` decimal(5,2) NOT NULL,
  `high_max` decimal(5,2) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `review_intervals` json DEFAULT NULL,
  `edd_trigger_ratings` json DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kyc_risk_methodologies`
--

INSERT INTO `kyc_risk_methodologies` (`id`, `organization_id`, `version`, `factor_weights`, `low_max`, `medium_max`, `high_max`, `is_active`, `created_by`, `created_at`, `updated_at`, `review_intervals`, `edd_trigger_ratings`) VALUES
(1, 1, 1, '{\"customer_profile\": \"20\", \"delivery_channel\": \"10\", \"products_services\": \"10\", \"geographic_exposure\": \"20\", \"transaction_profile\": \"30\", \"ownership_transparency\": \"10\"}', 25.00, 50.00, 100.00, 1, 2, '2026-12-05 11:38:30', '2026-12-05 11:38:30', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `kyc_risk_methodology_audit_logs`
--

CREATE TABLE `kyc_risk_methodology_audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `methodology_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metadata` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kyc_risk_methodology_audit_logs`
--

INSERT INTO `kyc_risk_methodology_audit_logs` (`id`, `organization_id`, `methodology_id`, `user_id`, `action`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 1, 2, 'methodology_published', '{\"version\": 1, \"thresholds\": {\"low_max\": \"25\", \"high_max\": \"100\", \"medium_max\": \"50\"}, \"factor_weights\": {\"customer_profile\": \"20\", \"delivery_channel\": \"10\", \"products_services\": \"10\", \"geographic_exposure\": \"20\", \"transaction_profile\": \"30\", \"ownership_transparency\": \"10\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:08:30');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_12_05_121714_create_organizations_table', 2),
(5, '2026_12_05_121715_create_organization_user_table', 2),
(6, '2026_12_05_122650_create_kyc_customers_table', 3),
(7, '2026_12_05_122651_create_kyc_customer_documents_table', 4),
(8, '2026_12_05_122652_create_kyc_document_audit_logs_table', 5),
(9, '2026_12_05_130000_enforce_kyc_document_tenant_integrity', 6),
(10, '2026_12_05_140000_create_kyc_ownership_relationships_table', 7),
(11, '2026_12_05_140100_create_kyc_ownership_audit_logs_table', 7),
(12, '2026_12_05_150000_create_kyc_risk_assessments_table', 8),
(13, '2026_12_05_150100_create_kyc_edd_tasks_table', 8),
(14, '2026_12_05_150200_create_kyc_risk_audit_logs_table', 8),
(15, '2026_12_05_150300_create_kyc_risk_methodologies_table', 9),
(16, '2026_12_05_150400_add_risk_score_to_kyc_risk_assessments', 9),
(17, '2026_12_05_160000_create_screening_runs_table', 10),
(18, '2026_12_05_160100_create_screening_matches_table', 10),
(19, '2026_12_05_160200_create_screening_audit_logs_table', 10),
(20, '2026_12_05_170000_create_compliance_cases_table', 11),
(21, '2026_12_05_170100_create_compliance_case_notes_table', 11),
(22, '2026_12_05_170200_create_compliance_case_audit_logs_table', 11),
(23, '2026_12_05_180000_create_compliance_policies_table', 12),
(24, '2026_12_05_180100_create_compliance_obligations_table', 12),
(25, '2026_12_05_180200_create_regulatory_filings_table', 12),
(26, '2026_12_05_180300_create_compliance_governance_audit_logs_table', 12),
(27, '2026_12_05_190000_add_is_platform_admin_to_users_table', 13),
(28, '2026_12_05_190100_create_organization_subscriptions_table', 13),
(29, '2026_12_05_180400_link_obligations_to_policies', 14),
(30, '2026_12_05_190200_add_features_to_organization_subscriptions', 15),
(31, '2026_12_05_190300_add_kyc_document_encryption_version', 16),
(32, '2026_12_05_200000_add_decision_notes_to_regulatory_filings', 17),
(33, '2026_12_05_210000_create_compliance_case_copilot_drafts_table', 18),
(34, '2026_12_05_220000_create_organization_invitations_table', 19),
(35, '2026_12_05_230000_create_compliance_report_templates_table', 20),
(36, '2026_12_05_240000_create_kyc_customer_audit_logs_table', 21),
(37, '2026_12_05_250000_create_kyc_risk_methodology_audit_logs_table', 22),
(38, '2026_12_05_260000_create_kyc_customer_review_logs_table', 23),
(39, '2026_12_05_270000_create_organization_provider_consents_table', 24),
(40, '2026_12_05_280000_add_past_due_grace_days_to_organization_subscriptions', 25),
(41, '2026_12_05_290000_add_evidence_document_to_kyc_ownership_relationships', 26),
(42, '2026_12_05_300000_add_evidence_document_to_kyc_edd_tasks', 27),
(43, '2026_12_06_010000_create_kyc_customer_imports_table', 28),
(44, '2026_12_06_020000_create_kyc_customer_drafts_table', 29),
(45, '2026_12_06_030000_create_organization_case_workflow_rules_table', 30),
(46, '2026_12_06_040000_create_organization_custom_roles_table', 31),
(47, '2026_12_06_041000_make_organization_custom_role_names_unique', 32),
(48, '2026_12_06_090000_add_organization_profile_fields_to_memberships', 33),
(49, '2026_12_06_100000_add_queued_processing_to_customer_imports', 34),
(50, '2026_12_06_110000_add_risk_review_intervals', 35),
(51, '2026_12_06_120000_add_edd_trigger_ratings_to_risk_methodologies', 36),
(52, '2026_12_06_130000_add_case_escalation_targets', 37),
(53, '2026_12_06_140000_create_case_escalation_alerts_table', 38),
(54, '2026_12_06_150000_add_configurable_case_review_stages', 39),
(55, '2026_12_06_160000_create_case_workflow_stage_alerts_table', 40),
(56, '2026_12_06_170000_create_platform_provider_settings_table', 41),
(57, '2026_12_06_180000_add_person_name_parts_to_kyc_customers', 42),
(58, '2026_12_06_180100_expand_encrypted_person_name_columns', 43),
(59, '2026_12_06_180200_add_screened_subject_fingerprint_to_runs', 44);

-- --------------------------------------------------------

--
-- Table structure for table `organizations`
--

CREATE TABLE `organizations` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `legal_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country_code` char(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'AE',
  `regulatory_framework` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `entity_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `settings` json DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organizations`
--

INSERT INTO `organizations` (`id`, `name`, `slug`, `legal_name`, `country_code`, `regulatory_framework`, `entity_type`, `status`, `settings`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Smart MLRO', 'smart-mlro', NULL, 'AE', NULL, NULL, 'active', NULL, 2, '2026-12-05 01:23:03', '2026-12-05 01:23:03', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `organization_case_workflow_rules`
--

CREATE TABLE `organization_case_workflow_rules` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `case_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `default_assignee_id` bigint UNSIGNED DEFAULT NULL,
  `sla_hours` smallint UNSIGNED DEFAULT NULL,
  `escalation_after_hours` smallint UNSIGNED DEFAULT NULL,
  `review_stages` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `organization_custom_roles`
--

CREATE TABLE `organization_custom_roles` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `role_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `permissions` json NOT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `organization_invitations`
--

CREATE TABLE `organization_invitations` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invited_by` bigint UNSIGNED DEFAULT NULL,
  `expires_at` timestamp NOT NULL,
  `accepted_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `organization_provider_consents`
--

CREATE TABLE `organization_provider_consents` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `service` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider_version` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scope_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope_statement` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `terms_reference` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `terms_version` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NOT NULL,
  `revoked_by` bigint UNSIGNED DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organization_provider_consents`
--

INSERT INTO `organization_provider_consents` (`id`, `organization_id`, `service`, `provider_key`, `provider_version`, `scope_hash`, `scope_statement`, `terms_reference`, `terms_version`, `approved_by`, `approved_at`, `revoked_by`, `revoked_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'screening', 'opensanctions', 'match-default-v1', '08c43e3898c794644234ab48ad00023e07144fc951fbbd3a8f923f10252d4023', 'OpenSanctions hosted Screening API, /match/default. The sanctions workflow queries the OpenSanctions sanction, sanction.linked, and debarment risk topics; the PEP workflow queries role.pep and role.rca. This adapter does not offer an adverse-media workflow because the reviewed OpenSanctions API documentation does not define one. Each selected category uses one metered match query. Returned API candidates are potential matches, not findings or clearance decisions. OpenSanctions commercial use requires the applicable API license/terms and API key. The configured base URL is https://api.opensanctions.org.\nAdapter-requested customer fields: name, customer_type, nationality, country_of_incorporation, date_of_birth, incorporation_date\nAccepted workflow categories (not a data coverage claim): sanctions, pep', 'Reviewed', '1', 2, '2026-12-05 11:06:16', 2, '2026-12-05 11:56:04', '2026-12-05 11:06:16', '2026-12-05 11:56:04'),
(2, 1, 'screening', 'opensanctions', 'match-default-v2', '0b6c799450e12881f70d6283520ce5e62de18e187f58cf6c1b85584e05f51367', 'OpenSanctions hosted Screening API, /match/default. The sanctions workflow queries the OpenSanctions sanction, sanction.linked, and debarment risk topics; the PEP workflow queries role.pep and role.rca. This adapter does not offer an adverse-media workflow because the reviewed OpenSanctions API documentation does not define one. Each selected category first uses one query with available identity details. If that returns no candidates, one additional name-only fallback query may be sent (up to two metered queries per selected category). Fallback candidates are labelled and require manual comparison of other identity attributes. Returned API candidates are potential matches, not findings or clearance decisions. OpenSanctions commercial use requires the applicable API license/terms and API key. The configured base URL is https://api.opensanctions.org.\nAdapter-requested customer fields: name, customer_type, nationality, country_of_incorporation, date_of_birth, incorporation_date\nAccepted workflow categories (not a data coverage claim): sanctions, pep', 'Changed the name only fallback', '2', 2, '2026-12-05 11:56:04', NULL, NULL, '2026-12-05 11:56:04', '2026-12-05 11:56:04');

-- --------------------------------------------------------

--
-- Table structure for table `organization_subscriptions`
--

CREATE TABLE `organization_subscriptions` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `plan_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'trialing',
  `seat_limit` int UNSIGNED DEFAULT NULL,
  `features` json DEFAULT NULL,
  `period_starts_at` date DEFAULT NULL,
  `period_ends_at` date DEFAULT NULL,
  `past_due_grace_days` smallint UNSIGNED DEFAULT NULL,
  `billing_customer_reference` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admin_notes` text COLLATE utf8mb4_unicode_ci,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organization_subscriptions`
--

INSERT INTO `organization_subscriptions` (`id`, `organization_id`, `plan_code`, `status`, `seat_limit`, `features`, `period_starts_at`, `period_ends_at`, `past_due_grace_days`, `billing_customer_reference`, `admin_notes`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'local-development', 'active', NULL, '[\"kyc\", \"kyc_documents\", \"ownership\", \"risk_edd\", \"screening\", \"case_management\", \"governance\", \"reports\"]', NULL, NULL, NULL, NULL, 'Synthetic local development access; no payment processing.', NULL, '2026-12-05 07:53:01', '2026-12-05 07:53:01');

-- --------------------------------------------------------

--
-- Table structure for table `organization_user`
--

CREATE TABLE `organization_user` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `role` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'invited',
  `invited_at` timestamp NULL DEFAULT NULL,
  `joined_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `display_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `job_title` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organization_user`
--

INSERT INTO `organization_user` (`id`, `organization_id`, `user_id`, `role`, `status`, `invited_at`, `joined_at`, `created_at`, `updated_at`, `display_name`, `job_title`) VALUES
(1, 1, 2, 'mlro', 'active', NULL, '2026-12-05 01:23:03', '2026-12-05 01:23:03', '2026-12-05 11:04:58', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `platform_audit_logs`
--

CREATE TABLE `platform_audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `platform_provider_settings`
--

CREATE TABLE `platform_provider_settings` (
  `id` tinyint UNSIGNED NOT NULL,
  `screening_provider` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `screening_external_data_approved` tinyint(1) NOT NULL DEFAULT '0',
  `screening_api_key_mode` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'environment',
  `screening_api_key_ciphertext` longtext COLLATE utf8mb4_unicode_ci,
  `screening_match_threshold` decimal(4,3) NOT NULL DEFAULT '0.700',
  `screening_match_limit` smallint UNSIGNED NOT NULL DEFAULT '5',
  `screening_terms_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `screening_terms_version` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `regulatory_filings`
--

CREATE TABLE `regulatory_filings` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `report_template_id` bigint UNSIGNED DEFAULT NULL,
  `report_type` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `regulator` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reporting_period` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `filing_notes` text COLLATE utf8mb4_unicode_ci,
  `submission_reference` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prepared_by` bigint UNSIGNED DEFAULT NULL,
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `filed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `decision_notes` text COLLATE utf8mb4_unicode_ci,
  `template_version` int UNSIGNED DEFAULT NULL,
  `report_template_snapshot` json DEFAULT NULL,
  `report_data` longtext COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `screening_audit_logs`
--

CREATE TABLE `screening_audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `screening_run_id` bigint UNSIGNED NOT NULL,
  `screening_match_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metadata` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `screening_audit_logs`
--

INSERT INTO `screening_audit_logs` (`id`, `organization_id`, `screening_run_id`, `screening_match_id`, `user_id`, `action`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 1, NULL, 2, 'screening_completed', '{\"categories\": [\"sanctions\", \"pep\", \"adverse_media\"], \"provider_key\": \"synthetic_demo\", \"candidate_count\": 0}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 10:23:56'),
(2, 1, 2, NULL, 2, 'screening_completed', '{\"categories\": [\"sanctions\", \"pep\", \"adverse_media\"], \"provider_key\": \"synthetic_demo\", \"candidate_count\": 0}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 12:44:08'),
(3, 1, 3, NULL, 2, 'screening_completed', '{\"categories\": [\"sanctions\", \"pep\", \"adverse_media\"], \"provider_key\": \"synthetic_demo\", \"candidate_count\": 0}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 14:48:17'),
(4, 1, 4, NULL, 2, 'screening_completed', '{\"categories\": [\"sanctions\", \"pep\"], \"provider_key\": \"opensanctions\", \"candidate_count\": 0}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 16:36:58'),
(5, 1, 5, 1, 2, 'candidate_returned', '{\"category\": \"pep\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 16:41:34'),
(6, 1, 5, NULL, 2, 'screening_completed', '{\"categories\": [\"sanctions\", \"pep\"], \"provider_key\": \"opensanctions\", \"candidate_count\": 1}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 16:41:34'),
(7, 1, 6, NULL, 2, 'screening_completed', '{\"categories\": [\"sanctions\", \"pep\"], \"provider_key\": \"opensanctions\", \"candidate_count\": 0}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:01:32'),
(8, 1, 7, NULL, 2, 'screening_completed', '{\"categories\": [\"sanctions\", \"pep\"], \"provider_key\": \"opensanctions\", \"candidate_count\": 0}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:10:32'),
(9, 1, 8, NULL, 2, 'screening_completed', '{\"categories\": [\"sanctions\", \"pep\"], \"provider_key\": \"opensanctions\", \"candidate_count\": 0}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:13:16'),
(10, 1, 9, 2, 2, 'candidate_returned', '{\"category\": \"sanctions\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:26:35'),
(11, 1, 9, 3, 2, 'candidate_returned', '{\"category\": \"pep\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:26:35'),
(12, 1, 9, NULL, 2, 'screening_completed', '{\"categories\": [\"sanctions\", \"pep\"], \"provider_key\": \"opensanctions\", \"candidate_count\": 2}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:26:35'),
(13, 1, 9, 2, 2, 'match_review_changed', '{\"to\": \"in_review\", \"from\": \"pending\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:27:11'),
(14, 1, 9, 3, 2, 'match_review_changed', '{\"to\": \"confirmed_match\", \"from\": \"pending\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:27:22'),
(15, 1, 9, 2, 2, 'match_review_changed', '{\"to\": \"confirmed_match\", \"from\": \"in_review\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 17:27:37');

-- --------------------------------------------------------

--
-- Table structure for table `screening_matches`
--

CREATE TABLE `screening_matches` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `screening_run_id` bigint UNSIGNED NOT NULL,
  `category` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `candidate_name` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_record_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `match_type` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `match_score` decimal(5,2) DEFAULT NULL,
  `evidence_summary` text COLLATE utf8mb4_unicode_ci,
  `source_as_of` date DEFAULT NULL,
  `review_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `review_notes` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by` bigint UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `screening_matches`
--

INSERT INTO `screening_matches` (`id`, `organization_id`, `screening_run_id`, `category`, `candidate_name`, `source_name`, `source_record_reference`, `match_type`, `match_score`, `evidence_summary`, `source_as_of`, `review_status`, `review_notes`, `reviewed_by`, `reviewed_at`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 1, 5, 'pep', 'V. Senthil Balaji', 'OpenSanctions: ann_pep_positions, wd_categories, wikidata, wd_peps', 'Q7906247', 'OpenSanctions API / best', 100.00, 'OpenSanctions risk topics: role.pep, role.pol; Datasets: ann_pep_positions, wd_categories, wikidata, wd_peps', NULL, 'pending', NULL, NULL, NULL, NULL, '2026-12-05 11:11:34', '2026-12-05 11:11:34'),
(2, 1, 9, 'sanctions', 'Yevgeny Prigozhin', 'OpenSanctions: nz_russia_sanctions, au_dfat_sanctions, us_fbi_most_wanted, ext_icij_offshoreleaks, us_sam_exclusions, wd_peps, wd_curated, jp_mof_sanctions and 23 more', 'Q20850503', 'OpenSanctions API / best / name-only fallback', 100.00, 'OpenSanctions risk topics: debarment, role.pep, wanted, export.control, crime.war, crime, sanction, corp.disqual, poi; Program IDs: NZ-RSA2022, GB-LBY, EU-UKR, AU-UKRAINE, CA-SEMA, SECO-UKRAINE, UA-SA1644, US-UKRRUS-REL; Datasets: nz_russia_sanctions, au_dfat_sanctions, us_fbi_most_wanted, ext_icij_offshoreleaks, us_sam_exclusions, wd_peps, wd_curated, jp_mof_sanctions, ru_dossier_center_poi, gb_fcdo_sanctions, us_trade_csl, ua_war_sanctions, mc_fund_freezes, ext_ru_egrul, be_fod_sanctions, wikidata, tw_shtc, eu_fsf, ext_us_ofac_press_releases, ch_seco_sanctions; Found by name-only fallback after the detailed query returned no candidates; compare date of birth, nationality, and other identity details during human review.', NULL, 'confirmed_match', 'matched', 2, '2026-12-05 11:57:37', 2, '2026-12-05 11:56:35', '2026-12-05 11:57:37'),
(3, 1, 9, 'pep', 'Yevgeny Prigozhin', 'OpenSanctions: nz_russia_sanctions, au_dfat_sanctions, us_fbi_most_wanted, ext_icij_offshoreleaks, us_sam_exclusions, wd_peps, wd_curated, jp_mof_sanctions and 23 more', 'Q20850503', 'OpenSanctions API / best / name-only fallback', 100.00, 'OpenSanctions risk topics: debarment, role.pep, wanted, export.control, crime.war, crime, sanction, corp.disqual, poi; Program IDs: NZ-RSA2022, GB-LBY, EU-UKR, AU-UKRAINE, CA-SEMA, SECO-UKRAINE, UA-SA1644, US-UKRRUS-REL; Datasets: nz_russia_sanctions, au_dfat_sanctions, us_fbi_most_wanted, ext_icij_offshoreleaks, us_sam_exclusions, wd_peps, wd_curated, jp_mof_sanctions, ru_dossier_center_poi, gb_fcdo_sanctions, us_trade_csl, ua_war_sanctions, mc_fund_freezes, ext_ru_egrul, be_fod_sanctions, wikidata, tw_shtc, eu_fsf, ext_us_ofac_press_releases, ch_seco_sanctions; Found by name-only fallback after the detailed query returned no candidates; compare date of birth, nationality, and other identity details during human review.', NULL, 'confirmed_match', 'matched', 2, '2026-12-05 11:57:22', 2, '2026-12-05 11:56:35', '2026-12-05 11:57:22');

-- --------------------------------------------------------

--
-- Table structure for table `screening_runs`
--

CREATE TABLE `screening_runs` (
  `id` bigint UNSIGNED NOT NULL,
  `organization_id` bigint UNSIGNED NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `provider_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider_label` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider_version` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scope_statement` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `categories` json NOT NULL,
  `subject_fields` json DEFAULT NULL,
  `subject_fingerprint` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `provider_run_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `failure_code` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `initiated_by` bigint UNSIGNED DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `screening_runs`
--

INSERT INTO `screening_runs` (`id`, `organization_id`, `customer_id`, `provider_key`, `provider_label`, `provider_version`, `scope_statement`, `categories`, `subject_fields`, `subject_fingerprint`, `status`, `provider_run_reference`, `failure_code`, `initiated_by`, `started_at`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'synthetic_demo', 'Synthetic local demonstration', 'fictional-fixtures-v1', 'Synthetic development fixtures only. No real sanctions lists, PEP data, adverse-media sources, or production coverage. Do not use for customer compliance decisions.', '[\"sanctions\", \"pep\", \"adverse_media\"]', NULL, NULL, 'completed', NULL, NULL, 2, '2026-12-05 04:53:56', '2026-12-05 04:53:56', '2026-12-05 04:53:56', '2026-12-05 04:53:56'),
(2, 1, 1, 'synthetic_demo', 'Synthetic local demonstration', 'fictional-fixtures-v1', 'Synthetic development fixtures only. No real sanctions lists, PEP data, adverse-media sources, or production coverage. Do not use for customer compliance decisions.\nAdapter-requested customer fields: name\nAccepted workflow categories (not a data coverage claim): sanctions, pep, adverse_media', '[\"sanctions\", \"pep\", \"adverse_media\"]', NULL, NULL, 'completed', NULL, NULL, 2, '2026-12-05 07:14:08', '2026-12-05 07:14:08', '2026-12-05 07:14:08', '2026-12-05 07:14:08'),
(3, 1, 1, 'synthetic_demo', 'Synthetic local demonstration', 'fictional-fixtures-v1', 'Synthetic development fixtures only. No real sanctions lists, PEP data, adverse-media sources, or production coverage. Do not use for customer compliance decisions.\nAdapter-requested customer fields: name\nAccepted workflow categories (not a data coverage claim): sanctions, pep, adverse_media', '[\"sanctions\", \"pep\", \"adverse_media\"]', NULL, NULL, 'completed', NULL, NULL, 2, '2026-12-05 09:18:17', '2026-12-05 09:18:17', '2026-12-05 09:18:17', '2026-12-05 09:18:17'),
(4, 1, 1, 'opensanctions', 'OpenSanctions Screening API', 'match-default-v1', 'OpenSanctions hosted Screening API, /match/default. The sanctions workflow queries the OpenSanctions sanction, sanction.linked, and debarment risk topics; the PEP workflow queries role.pep and role.rca. This adapter does not offer an adverse-media workflow because the reviewed OpenSanctions API documentation does not define one. Each selected category uses one metered match query. Returned API candidates are potential matches, not findings or clearance decisions. OpenSanctions commercial use requires the applicable API license/terms and API key. The configured base URL is https://api.opensanctions.org.\nAdapter-requested customer fields: name, customer_type, nationality, country_of_incorporation, date_of_birth, incorporation_date\nAccepted workflow categories (not a data coverage claim): sanctions, pep', '[\"sanctions\", \"pep\"]', NULL, NULL, 'completed', NULL, NULL, 2, '2026-12-05 11:06:56', '2026-12-05 11:06:58', '2026-12-05 11:06:58', '2026-12-05 11:06:58'),
(5, 1, 1, 'opensanctions', 'OpenSanctions Screening API', 'match-default-v1', 'OpenSanctions hosted Screening API, /match/default. The sanctions workflow queries the OpenSanctions sanction, sanction.linked, and debarment risk topics; the PEP workflow queries role.pep and role.rca. This adapter does not offer an adverse-media workflow because the reviewed OpenSanctions API documentation does not define one. Each selected category uses one metered match query. Returned API candidates are potential matches, not findings or clearance decisions. OpenSanctions commercial use requires the applicable API license/terms and API key. The configured base URL is https://api.opensanctions.org.\nAdapter-requested customer fields: name, customer_type, nationality, country_of_incorporation, date_of_birth, incorporation_date\nAccepted workflow categories (not a data coverage claim): sanctions, pep', '[\"sanctions\", \"pep\"]', NULL, NULL, 'completed', NULL, NULL, 2, '2026-12-05 11:11:32', '2026-12-05 11:11:34', '2026-12-05 11:11:34', '2026-12-05 11:11:34'),
(6, 1, 2, 'opensanctions', 'OpenSanctions Screening API', 'match-default-v1', 'OpenSanctions hosted Screening API, /match/default. The sanctions workflow queries the OpenSanctions sanction, sanction.linked, and debarment risk topics; the PEP workflow queries role.pep and role.rca. This adapter does not offer an adverse-media workflow because the reviewed OpenSanctions API documentation does not define one. Each selected category uses one metered match query. Returned API candidates are potential matches, not findings or clearance decisions. OpenSanctions commercial use requires the applicable API license/terms and API key. The configured base URL is https://api.opensanctions.org.\nAdapter-requested customer fields: name, customer_type, nationality, country_of_incorporation, date_of_birth, incorporation_date\nAccepted workflow categories (not a data coverage claim): sanctions, pep', '[\"sanctions\", \"pep\"]', NULL, NULL, 'completed', NULL, NULL, 2, '2026-12-05 11:31:30', '2026-12-05 11:31:32', '2026-12-05 11:31:32', '2026-12-05 11:31:32'),
(7, 1, 2, 'opensanctions', 'OpenSanctions Screening API', 'match-default-v1', 'OpenSanctions hosted Screening API, /match/default. The sanctions workflow queries the OpenSanctions sanction, sanction.linked, and debarment risk topics; the PEP workflow queries role.pep and role.rca. This adapter does not offer an adverse-media workflow because the reviewed OpenSanctions API documentation does not define one. Each selected category uses one metered match query. Returned API candidates are potential matches, not findings or clearance decisions. OpenSanctions commercial use requires the applicable API license/terms and API key. The configured base URL is https://api.opensanctions.org.\nAdapter-requested customer fields: name, customer_type, nationality, country_of_incorporation, date_of_birth, incorporation_date\nAccepted workflow categories (not a data coverage claim): sanctions, pep', '[\"sanctions\", \"pep\"]', NULL, NULL, 'completed', NULL, NULL, 2, '2026-12-05 11:40:30', '2026-12-05 11:40:32', '2026-12-05 11:40:32', '2026-12-05 11:40:32'),
(8, 1, 2, 'opensanctions', 'OpenSanctions Screening API', 'match-default-v1', 'OpenSanctions hosted Screening API, /match/default. The sanctions workflow queries the OpenSanctions sanction, sanction.linked, and debarment risk topics; the PEP workflow queries role.pep and role.rca. This adapter does not offer an adverse-media workflow because the reviewed OpenSanctions API documentation does not define one. Each selected category uses one metered match query. Returned API candidates are potential matches, not findings or clearance decisions. OpenSanctions commercial use requires the applicable API license/terms and API key. The configured base URL is https://api.opensanctions.org.\nAdapter-requested customer fields: name, customer_type, nationality, country_of_incorporation, date_of_birth, incorporation_date\nAccepted workflow categories (not a data coverage claim): sanctions, pep', '[\"sanctions\", \"pep\"]', NULL, NULL, 'completed', NULL, NULL, 2, '2026-12-05 11:43:14', '2026-12-05 11:43:16', '2026-12-05 11:43:16', '2026-12-05 11:43:16'),
(9, 1, 2, 'opensanctions', 'OpenSanctions Screening API', 'match-default-v2', 'OpenSanctions hosted Screening API, /match/default. The sanctions workflow queries the OpenSanctions sanction, sanction.linked, and debarment risk topics; the PEP workflow queries role.pep and role.rca. This adapter does not offer an adverse-media workflow because the reviewed OpenSanctions API documentation does not define one. Each selected category first uses one query with available identity details. If that returns no candidates, one additional name-only fallback query may be sent (up to two metered queries per selected category). Fallback candidates are labelled and require manual comparison of other identity attributes. Returned API candidates are potential matches, not findings or clearance decisions. OpenSanctions commercial use requires the applicable API license/terms and API key. The configured base URL is https://api.opensanctions.org.\nAdapter-requested customer fields: name, customer_type, nationality, country_of_incorporation, date_of_birth, incorporation_date\nAccepted workflow categories (not a data coverage claim): sanctions, pep', '[\"sanctions\", \"pep\"]', NULL, NULL, 'completed', NULL, NULL, 2, '2026-12-05 11:56:30', '2026-12-05 11:56:35', '2026-12-05 11:56:35', '2026-12-05 11:56:35');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('MypdRtfj6XANmBgfxKdSMgQz5UVC8SpQNaKQmE3T', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', 'eyJfdG9rZW4iOiJsR05ZY2tNWTNuYmJ5bDl2Z0lBV3JWNjg5YkxFWlowbFlmNTl2YWdnIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDo4MDAwXC93b3Jrc3BhY2VcL2Nhc2Utd29ya2Zsb3dzIiwicm91dGUiOiJ3b3Jrc3BhY2UuY2FzZS13b3JrZmxvd3MifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MiwicGFzc3dvcmRfaGFzaF93ZWIiOiJlMzk2ZjI4MDYwN2VlOTdhMzY3MTYwN2YyMmMzYzgwY2FlYmMyMDk3NzcxOGI4MDE0NTMzNTJjMDdlMzJmZTNiIiwiYWN0aXZlX29yZ2FuaXphdGlvbl9pZCI6MX0=', 1796566705);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_platform_admin` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `is_platform_admin`, `remember_token`, `created_at`, `updated_at`) VALUES
(2, 'Sankar Chandrasekaran', 'shankarc@hotmail.com', NULL, '$2y$12$nhxtubcpozFwoDcMclok9.LmKW7hHmPWmHwB7ZZbkJ5k0Ypu463jm', 0, NULL, '2026-12-05 01:23:03', '2026-12-05 01:23:03');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `case_escalation_alerts`
--
ALTER TABLE `case_escalation_alerts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `case_escalation_alert_once_unique` (`organization_id`,`case_id`,`recipient_id`),
  ADD KEY `case_escalation_alert_inbox_idx` (`organization_id`,`recipient_id`,`read_at`,`created_at`);

--
-- Indexes for table `case_workflow_stage_alerts`
--
ALTER TABLE `case_workflow_stage_alerts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `case_workflow_alert_once_unique` (`organization_id`,`stage_id`,`recipient_id`),
  ADD KEY `case_workflow_alert_inbox_idx` (`organization_id`,`recipient_id`,`read_at`,`created_at`),
  ADD KEY `case_workflow_alert_case_fk` (`organization_id`,`case_id`);

--
-- Indexes for table `compliance_cases`
--
ALTER TABLE `compliance_cases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `compliance_cases_org_id_unique` (`organization_id`,`id`),
  ADD UNIQUE KEY `compliance_cases_org_reference_unique` (`organization_id`,`case_reference`),
  ADD UNIQUE KEY `compliance_cases_screening_match_unique` (`organization_id`,`screening_match_id`),
  ADD KEY `compliance_cases_assigned_to_foreign` (`assigned_to`),
  ADD KEY `compliance_cases_opened_by_foreign` (`opened_by`),
  ADD KEY `compliance_cases_decided_by_foreign` (`decided_by`),
  ADD KEY `compliance_cases_org_status_idx` (`organization_id`,`status`,`priority`),
  ADD KEY `compliance_cases_customer_org_fk` (`organization_id`,`customer_id`),
  ADD KEY `compliance_cases_org_due_idx` (`organization_id`,`status`,`due_at`),
  ADD KEY `compliance_cases_escalation_due_idx` (`organization_id`,`status`,`escalation_due_at`);

--
-- Indexes for table `compliance_case_audit_logs`
--
ALTER TABLE `compliance_case_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `compliance_case_audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `case_audit_org_case_idx` (`organization_id`,`case_id`,`created_at`);

--
-- Indexes for table `compliance_case_copilot_drafts`
--
ALTER TABLE `compliance_case_copilot_drafts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `case_copilot_drafts_org_id_unique` (`organization_id`,`id`),
  ADD KEY `compliance_case_copilot_drafts_created_by_foreign` (`created_by`),
  ADD KEY `compliance_case_copilot_drafts_reviewed_by_foreign` (`reviewed_by`),
  ADD KEY `case_copilot_drafts_org_case_idx` (`organization_id`,`case_id`,`created_at`);

--
-- Indexes for table `compliance_case_notes`
--
ALTER TABLE `compliance_case_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `compliance_case_notes_user_id_foreign` (`user_id`),
  ADD KEY `case_notes_org_case_idx` (`organization_id`,`case_id`,`created_at`);

--
-- Indexes for table `compliance_case_workflow_stages`
--
ALTER TABLE `compliance_case_workflow_stages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `case_workflow_stage_order_unique` (`organization_id`,`case_id`,`step_order`),
  ADD UNIQUE KEY `case_workflow_stage_org_id_unique` (`organization_id`,`id`),
  ADD KEY `compliance_case_workflow_stages_completed_by_foreign` (`completed_by`),
  ADD KEY `case_workflow_stage_queue_idx` (`organization_id`,`status`,`due_at`),
  ADD KEY `case_workflow_stage_assignee_fk` (`organization_id`,`assigned_to`);

--
-- Indexes for table `compliance_governance_audit_logs`
--
ALTER TABLE `compliance_governance_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `compliance_governance_audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `governance_audit_subject_idx` (`organization_id`,`subject_type`,`subject_id`,`created_at`);

--
-- Indexes for table `compliance_obligations`
--
ALTER TABLE `compliance_obligations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `compliance_obligations_org_id_unique` (`organization_id`,`id`),
  ADD KEY `compliance_obligations_owner_id_foreign` (`owner_id`),
  ADD KEY `compliance_obligations_completed_by_foreign` (`completed_by`),
  ADD KEY `compliance_obligations_org_status_idx` (`organization_id`,`status`,`due_date`),
  ADD KEY `obligations_policy_org_idx` (`organization_id`,`policy_id`);

--
-- Indexes for table `compliance_policies`
--
ALTER TABLE `compliance_policies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `compliance_policies_org_id_unique` (`organization_id`,`id`),
  ADD KEY `compliance_policies_owner_id_foreign` (`owner_id`),
  ADD KEY `compliance_policies_approved_by_foreign` (`approved_by`),
  ADD KEY `compliance_policies_org_status_idx` (`organization_id`,`status`,`review_due_at`);

--
-- Indexes for table `compliance_report_templates`
--
ALTER TABLE `compliance_report_templates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `report_templates_org_id_unique` (`organization_id`,`id`),
  ADD UNIQUE KEY `report_templates_org_title_version_unique` (`organization_id`,`title`,`version`),
  ADD KEY `compliance_report_templates_created_by_foreign` (`created_by`),
  ADD KEY `compliance_report_templates_approved_by_foreign` (`approved_by`),
  ADD KEY `report_templates_org_status_idx` (`organization_id`,`status`,`title`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kyc_customers`
--
ALTER TABLE `kyc_customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kyc_customers_organization_id_customer_reference_unique` (`organization_id`,`customer_reference`),
  ADD UNIQUE KEY `kyc_customers_org_id_unique` (`organization_id`,`id`),
  ADD KEY `kyc_customers_created_by_foreign` (`created_by`),
  ADD KEY `kyc_customers_assigned_to_foreign` (`assigned_to`),
  ADD KEY `kyc_customers_organization_id_kyc_status_index` (`organization_id`,`kyc_status`),
  ADD KEY `kyc_customers_organization_id_risk_rating_index` (`organization_id`,`risk_rating`),
  ADD KEY `kyc_customers_organization_id_customer_type_index` (`organization_id`,`customer_type`),
  ADD KEY `kyc_customers_review_due_idx` (`organization_id`,`next_review_due_at`);

--
-- Indexes for table `kyc_customer_audit_logs`
--
ALTER TABLE `kyc_customer_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kyc_customer_audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `kyc_customer_audit_timeline_idx` (`organization_id`,`customer_id`,`created_at`);

--
-- Indexes for table `kyc_customer_documents`
--
ALTER TABLE `kyc_customer_documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kyc_customer_documents_stored_filename_unique` (`stored_filename`),
  ADD UNIQUE KEY `kyc_docs_org_id_unique` (`organization_id`,`id`),
  ADD UNIQUE KEY `kyc_docs_org_customer_id_unique` (`organization_id`,`kyc_customer_id`,`id`),
  ADD KEY `kyc_customer_documents_kyc_customer_id_foreign` (`kyc_customer_id`),
  ADD KEY `kyc_customer_documents_uploaded_by_foreign` (`uploaded_by`),
  ADD KEY `kyc_customer_documents_verified_by_foreign` (`verified_by`),
  ADD KEY `kyc_docs_org_customer_idx` (`organization_id`,`kyc_customer_id`),
  ADD KEY `kyc_docs_org_status_idx` (`organization_id`,`verification_status`);

--
-- Indexes for table `kyc_customer_drafts`
--
ALTER TABLE `kyc_customer_drafts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kyc_customer_drafts_public_id_unique` (`public_id`),
  ADD KEY `kyc_customer_drafts_user_id_foreign` (`user_id`),
  ADD KEY `kyc_customer_draft_owner_idx` (`organization_id`,`user_id`,`updated_at`),
  ADD KEY `kyc_customer_draft_expiry_idx` (`expires_at`);

--
-- Indexes for table `kyc_customer_imports`
--
ALTER TABLE `kyc_customer_imports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kyc_customer_imports_created_by_foreign` (`created_by`),
  ADD KEY `kyc_customer_import_org_status_idx` (`organization_id`,`status`,`created_at`),
  ADD KEY `kyc_customer_import_expiry_idx` (`status`,`expires_at`),
  ADD KEY `kyc_customer_imports_confirmed_by_foreign` (`confirmed_by`),
  ADD KEY `kyc_import_queue_org_status_idx` (`organization_id`,`status`,`processing_started_at`);

--
-- Indexes for table `kyc_customer_review_logs`
--
ALTER TABLE `kyc_customer_review_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kyc_customer_review_logs_user_id_foreign` (`user_id`),
  ADD KEY `kyc_customer_review_timeline_idx` (`organization_id`,`customer_id`,`created_at`);

--
-- Indexes for table `kyc_document_audit_logs`
--
ALTER TABLE `kyc_document_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kyc_document_audit_logs_document_id_foreign` (`document_id`),
  ADD KEY `kyc_document_audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `kyc_doc_audit_org_doc_idx` (`organization_id`,`document_id`,`created_at`),
  ADD KEY `kyc_doc_audit_org_action_idx` (`organization_id`,`action`);

--
-- Indexes for table `kyc_edd_tasks`
--
ALTER TABLE `kyc_edd_tasks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kyc_edd_tasks_org_id_unique` (`organization_id`,`id`),
  ADD KEY `kyc_edd_tasks_assigned_to_foreign` (`assigned_to`),
  ADD KEY `kyc_edd_tasks_created_by_foreign` (`created_by`),
  ADD KEY `kyc_edd_tasks_updated_by_foreign` (`updated_by`),
  ADD KEY `kyc_edd_org_assessment_status_idx` (`organization_id`,`assessment_id`,`status`),
  ADD KEY `kyc_edd_evidence_idx` (`organization_id`,`evidence_document_id`);

--
-- Indexes for table `kyc_ownership_audit_logs`
--
ALTER TABLE `kyc_ownership_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kyc_ownership_audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `kyc_ownership_audit_org_rel_idx` (`organization_id`,`relationship_id`,`created_at`);

--
-- Indexes for table `kyc_ownership_relationships`
--
ALTER TABLE `kyc_ownership_relationships`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kyc_ownership_org_id_unique` (`organization_id`,`id`),
  ADD UNIQUE KEY `kyc_ownership_pair_unique` (`organization_id`,`owned_customer_id`,`owner_customer_id`),
  ADD UNIQUE KEY `kyc_ownership_org_owned_id_unique` (`organization_id`,`owned_customer_id`,`id`),
  ADD KEY `kyc_ownership_relationships_created_by_foreign` (`created_by`),
  ADD KEY `kyc_ownership_relationships_reviewed_by_foreign` (`reviewed_by`),
  ADD KEY `kyc_ownership_org_owned_idx` (`organization_id`,`owned_customer_id`,`status`),
  ADD KEY `kyc_ownership_org_owner_idx` (`organization_id`,`owner_customer_id`),
  ADD KEY `kyc_ownership_evidence_idx` (`organization_id`,`owned_customer_id`,`evidence_document_id`);

--
-- Indexes for table `kyc_risk_assessments`
--
ALTER TABLE `kyc_risk_assessments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kyc_risk_assessments_org_id_unique` (`organization_id`,`id`),
  ADD UNIQUE KEY `kyc_risk_customer_version_unique` (`organization_id`,`customer_id`,`version`),
  ADD KEY `kyc_risk_assessments_created_by_foreign` (`created_by`),
  ADD KEY `kyc_risk_assessments_reviewed_by_foreign` (`reviewed_by`),
  ADD KEY `kyc_risk_org_customer_status_idx` (`organization_id`,`customer_id`,`status`);

--
-- Indexes for table `kyc_risk_audit_logs`
--
ALTER TABLE `kyc_risk_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kyc_risk_audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `kyc_risk_audit_org_assessment_idx` (`organization_id`,`assessment_id`,`created_at`),
  ADD KEY `kyc_risk_audit_edd_org_fk` (`organization_id`,`edd_task_id`);

--
-- Indexes for table `kyc_risk_methodologies`
--
ALTER TABLE `kyc_risk_methodologies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kyc_risk_methodologies_org_id_unique` (`organization_id`,`id`),
  ADD UNIQUE KEY `kyc_risk_methodology_version_unique` (`organization_id`,`version`),
  ADD KEY `kyc_risk_methodologies_created_by_foreign` (`created_by`),
  ADD KEY `kyc_risk_methodology_active_idx` (`organization_id`,`is_active`);

--
-- Indexes for table `kyc_risk_methodology_audit_logs`
--
ALTER TABLE `kyc_risk_methodology_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kyc_risk_methodology_audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `kyc_risk_method_audit_timeline_idx` (`organization_id`,`methodology_id`,`created_at`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `organizations`
--
ALTER TABLE `organizations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `organizations_slug_unique` (`slug`),
  ADD KEY `organizations_created_by_foreign` (`created_by`),
  ADD KEY `organizations_status_country_code_index` (`status`,`country_code`);

--
-- Indexes for table `organization_case_workflow_rules`
--
ALTER TABLE `organization_case_workflow_rules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `org_case_workflow_type_unique` (`organization_id`,`case_type`),
  ADD KEY `org_case_workflow_assignee_idx` (`organization_id`,`default_assignee_id`);

--
-- Indexes for table `organization_custom_roles`
--
ALTER TABLE `organization_custom_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `organization_custom_roles_organization_id_role_key_unique` (`organization_id`,`role_key`),
  ADD UNIQUE KEY `organization_custom_roles_organization_id_name_unique` (`organization_id`,`name`),
  ADD KEY `organization_custom_roles_created_by_foreign` (`created_by`);

--
-- Indexes for table `organization_invitations`
--
ALTER TABLE `organization_invitations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `organization_invitation_org_email_unique` (`organization_id`,`email`),
  ADD UNIQUE KEY `organization_invitations_token_hash_unique` (`token_hash`),
  ADD KEY `organization_invitations_invited_by_foreign` (`invited_by`),
  ADD KEY `organization_invitation_pending_idx` (`organization_id`,`accepted_at`,`revoked_at`,`expires_at`);

--
-- Indexes for table `organization_provider_consents`
--
ALTER TABLE `organization_provider_consents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `organization_provider_consents_approved_by_foreign` (`approved_by`),
  ADD KEY `organization_provider_consents_revoked_by_foreign` (`revoked_by`),
  ADD KEY `provider_consent_lookup_idx` (`organization_id`,`service`,`provider_key`,`provider_version`,`revoked_at`);

--
-- Indexes for table `organization_subscriptions`
--
ALTER TABLE `organization_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `organization_subscriptions_organization_id_unique` (`organization_id`),
  ADD KEY `organization_subscriptions_updated_by_foreign` (`updated_by`),
  ADD KEY `organization_subscriptions_status_period_ends_at_index` (`status`,`period_ends_at`);

--
-- Indexes for table `organization_user`
--
ALTER TABLE `organization_user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `organization_user_organization_id_user_id_unique` (`organization_id`,`user_id`),
  ADD KEY `organization_user_user_id_foreign` (`user_id`),
  ADD KEY `organization_user_organization_id_role_status_index` (`organization_id`,`role`,`status`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `platform_audit_logs`
--
ALTER TABLE `platform_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `platform_audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `platform_audit_logs_organization_id_created_at_index` (`organization_id`,`created_at`);

--
-- Indexes for table `platform_provider_settings`
--
ALTER TABLE `platform_provider_settings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `platform_provider_settings_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `regulatory_filings`
--
ALTER TABLE `regulatory_filings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `regulatory_filings_org_id_unique` (`organization_id`,`id`),
  ADD KEY `regulatory_filings_prepared_by_foreign` (`prepared_by`),
  ADD KEY `regulatory_filings_approved_by_foreign` (`approved_by`),
  ADD KEY `regulatory_filings_org_status_idx` (`organization_id`,`status`,`due_date`),
  ADD KEY `filings_org_template_idx` (`organization_id`,`report_template_id`);

--
-- Indexes for table `screening_audit_logs`
--
ALTER TABLE `screening_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `screening_audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `screening_audit_org_run_idx` (`organization_id`,`screening_run_id`,`created_at`),
  ADD KEY `screening_audit_match_org_fk` (`organization_id`,`screening_match_id`);

--
-- Indexes for table `screening_matches`
--
ALTER TABLE `screening_matches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `screening_matches_org_id_unique` (`organization_id`,`id`),
  ADD KEY `screening_matches_reviewed_by_foreign` (`reviewed_by`),
  ADD KEY `screening_matches_updated_by_foreign` (`updated_by`),
  ADD KEY `screening_matches_org_review_idx` (`organization_id`,`review_status`,`category`),
  ADD KEY `screening_matches_run_org_fk` (`organization_id`,`screening_run_id`);

--
-- Indexes for table `screening_runs`
--
ALTER TABLE `screening_runs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `screening_runs_org_id_unique` (`organization_id`,`id`),
  ADD KEY `screening_runs_initiated_by_foreign` (`initiated_by`),
  ADD KEY `screening_runs_org_customer_idx` (`organization_id`,`customer_id`,`created_at`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `case_escalation_alerts`
--
ALTER TABLE `case_escalation_alerts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `case_workflow_stage_alerts`
--
ALTER TABLE `case_workflow_stage_alerts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `compliance_cases`
--
ALTER TABLE `compliance_cases`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `compliance_case_audit_logs`
--
ALTER TABLE `compliance_case_audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `compliance_case_copilot_drafts`
--
ALTER TABLE `compliance_case_copilot_drafts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `compliance_case_notes`
--
ALTER TABLE `compliance_case_notes`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `compliance_case_workflow_stages`
--
ALTER TABLE `compliance_case_workflow_stages`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `compliance_governance_audit_logs`
--
ALTER TABLE `compliance_governance_audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `compliance_obligations`
--
ALTER TABLE `compliance_obligations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `compliance_policies`
--
ALTER TABLE `compliance_policies`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `compliance_report_templates`
--
ALTER TABLE `compliance_report_templates`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kyc_customers`
--
ALTER TABLE `kyc_customers`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `kyc_customer_audit_logs`
--
ALTER TABLE `kyc_customer_audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `kyc_customer_documents`
--
ALTER TABLE `kyc_customer_documents`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `kyc_customer_drafts`
--
ALTER TABLE `kyc_customer_drafts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kyc_customer_imports`
--
ALTER TABLE `kyc_customer_imports`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kyc_customer_review_logs`
--
ALTER TABLE `kyc_customer_review_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `kyc_document_audit_logs`
--
ALTER TABLE `kyc_document_audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `kyc_edd_tasks`
--
ALTER TABLE `kyc_edd_tasks`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kyc_ownership_audit_logs`
--
ALTER TABLE `kyc_ownership_audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kyc_ownership_relationships`
--
ALTER TABLE `kyc_ownership_relationships`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kyc_risk_assessments`
--
ALTER TABLE `kyc_risk_assessments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `kyc_risk_audit_logs`
--
ALTER TABLE `kyc_risk_audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `kyc_risk_methodologies`
--
ALTER TABLE `kyc_risk_methodologies`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `kyc_risk_methodology_audit_logs`
--
ALTER TABLE `kyc_risk_methodology_audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT for table `organizations`
--
ALTER TABLE `organizations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `organization_case_workflow_rules`
--
ALTER TABLE `organization_case_workflow_rules`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `organization_custom_roles`
--
ALTER TABLE `organization_custom_roles`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `organization_invitations`
--
ALTER TABLE `organization_invitations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `organization_provider_consents`
--
ALTER TABLE `organization_provider_consents`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `organization_subscriptions`
--
ALTER TABLE `organization_subscriptions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `organization_user`
--
ALTER TABLE `organization_user`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `platform_audit_logs`
--
ALTER TABLE `platform_audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `regulatory_filings`
--
ALTER TABLE `regulatory_filings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `screening_audit_logs`
--
ALTER TABLE `screening_audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `screening_matches`
--
ALTER TABLE `screening_matches`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `screening_runs`
--
ALTER TABLE `screening_runs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `case_escalation_alerts`
--
ALTER TABLE `case_escalation_alerts`
  ADD CONSTRAINT `case_escalation_alert_case_org_fk` FOREIGN KEY (`organization_id`,`case_id`) REFERENCES `compliance_cases` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `case_escalation_alert_member_org_fk` FOREIGN KEY (`organization_id`,`recipient_id`) REFERENCES `organization_user` (`organization_id`, `user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `case_escalation_alerts_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `case_workflow_stage_alerts`
--
ALTER TABLE `case_workflow_stage_alerts`
  ADD CONSTRAINT `case_workflow_alert_case_fk` FOREIGN KEY (`organization_id`,`case_id`) REFERENCES `compliance_cases` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `case_workflow_alert_member_fk` FOREIGN KEY (`organization_id`,`recipient_id`) REFERENCES `organization_user` (`organization_id`, `user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `case_workflow_alert_stage_fk` FOREIGN KEY (`organization_id`,`stage_id`) REFERENCES `compliance_case_workflow_stages` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `case_workflow_stage_alerts_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `compliance_cases`
--
ALTER TABLE `compliance_cases`
  ADD CONSTRAINT `compliance_cases_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_cases_customer_org_fk` FOREIGN KEY (`organization_id`,`customer_id`) REFERENCES `kyc_customers` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_cases_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_cases_opened_by_foreign` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_cases_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_cases_screening_match_org_fk` FOREIGN KEY (`organization_id`,`screening_match_id`) REFERENCES `screening_matches` (`organization_id`, `id`) ON DELETE CASCADE;

--
-- Constraints for table `compliance_case_audit_logs`
--
ALTER TABLE `compliance_case_audit_logs`
  ADD CONSTRAINT `case_audit_case_org_fk` FOREIGN KEY (`organization_id`,`case_id`) REFERENCES `compliance_cases` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_case_audit_logs_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_case_audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `compliance_case_copilot_drafts`
--
ALTER TABLE `compliance_case_copilot_drafts`
  ADD CONSTRAINT `case_copilot_drafts_case_org_fk` FOREIGN KEY (`organization_id`,`case_id`) REFERENCES `compliance_cases` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_case_copilot_drafts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_case_copilot_drafts_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_case_copilot_drafts_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `compliance_case_notes`
--
ALTER TABLE `compliance_case_notes`
  ADD CONSTRAINT `case_notes_case_org_fk` FOREIGN KEY (`organization_id`,`case_id`) REFERENCES `compliance_cases` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_case_notes_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_case_notes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `compliance_case_workflow_stages`
--
ALTER TABLE `compliance_case_workflow_stages`
  ADD CONSTRAINT `case_workflow_stage_assignee_fk` FOREIGN KEY (`organization_id`,`assigned_to`) REFERENCES `organization_user` (`organization_id`, `user_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `case_workflow_stage_case_fk` FOREIGN KEY (`organization_id`,`case_id`) REFERENCES `compliance_cases` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_case_workflow_stages_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_case_workflow_stages_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `compliance_governance_audit_logs`
--
ALTER TABLE `compliance_governance_audit_logs`
  ADD CONSTRAINT `compliance_governance_audit_logs_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_governance_audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `compliance_obligations`
--
ALTER TABLE `compliance_obligations`
  ADD CONSTRAINT `compliance_obligations_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_obligations_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_obligations_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `obligations_policy_org_fk` FOREIGN KEY (`organization_id`,`policy_id`) REFERENCES `compliance_policies` (`organization_id`, `id`) ON DELETE RESTRICT;

--
-- Constraints for table `compliance_policies`
--
ALTER TABLE `compliance_policies`
  ADD CONSTRAINT `compliance_policies_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_policies_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_policies_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `compliance_report_templates`
--
ALTER TABLE `compliance_report_templates`
  ADD CONSTRAINT `compliance_report_templates_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_report_templates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_report_templates_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `kyc_customers`
--
ALTER TABLE `kyc_customers`
  ADD CONSTRAINT `kyc_customers_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_customers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_customers_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `kyc_customer_audit_logs`
--
ALTER TABLE `kyc_customer_audit_logs`
  ADD CONSTRAINT `kyc_customer_audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_customer_audit_org_customer_fk` FOREIGN KEY (`organization_id`,`customer_id`) REFERENCES `kyc_customers` (`organization_id`, `id`) ON DELETE CASCADE;

--
-- Constraints for table `kyc_customer_documents`
--
ALTER TABLE `kyc_customer_documents`
  ADD CONSTRAINT `kyc_customer_documents_kyc_customer_id_foreign` FOREIGN KEY (`kyc_customer_id`) REFERENCES `kyc_customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_customer_documents_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_customer_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_customer_documents_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_docs_org_customer_fk` FOREIGN KEY (`organization_id`,`kyc_customer_id`) REFERENCES `kyc_customers` (`organization_id`, `id`) ON DELETE CASCADE;

--
-- Constraints for table `kyc_customer_drafts`
--
ALTER TABLE `kyc_customer_drafts`
  ADD CONSTRAINT `kyc_customer_draft_org_user_fk` FOREIGN KEY (`organization_id`,`user_id`) REFERENCES `organization_user` (`organization_id`, `user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_customer_drafts_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_customer_drafts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `kyc_customer_imports`
--
ALTER TABLE `kyc_customer_imports`
  ADD CONSTRAINT `kyc_customer_imports_confirmed_by_foreign` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_customer_imports_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_customer_imports_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `kyc_customer_review_logs`
--
ALTER TABLE `kyc_customer_review_logs`
  ADD CONSTRAINT `kyc_customer_review_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_customer_review_org_customer_fk` FOREIGN KEY (`organization_id`,`customer_id`) REFERENCES `kyc_customers` (`organization_id`, `id`) ON DELETE CASCADE;

--
-- Constraints for table `kyc_document_audit_logs`
--
ALTER TABLE `kyc_document_audit_logs`
  ADD CONSTRAINT `kyc_doc_audit_org_document_fk` FOREIGN KEY (`organization_id`,`document_id`) REFERENCES `kyc_customer_documents` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_document_audit_logs_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `kyc_customer_documents` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_document_audit_logs_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_document_audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `kyc_edd_tasks`
--
ALTER TABLE `kyc_edd_tasks`
  ADD CONSTRAINT `kyc_edd_assessment_org_fk` FOREIGN KEY (`organization_id`,`assessment_id`) REFERENCES `kyc_risk_assessments` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_edd_evidence_document_org_fk` FOREIGN KEY (`organization_id`,`evidence_document_id`) REFERENCES `kyc_customer_documents` (`organization_id`, `id`),
  ADD CONSTRAINT `kyc_edd_tasks_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_edd_tasks_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_edd_tasks_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_edd_tasks_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `kyc_ownership_audit_logs`
--
ALTER TABLE `kyc_ownership_audit_logs`
  ADD CONSTRAINT `kyc_ownership_audit_logs_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_ownership_audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_ownership_audit_org_rel_fk` FOREIGN KEY (`organization_id`,`relationship_id`) REFERENCES `kyc_ownership_relationships` (`organization_id`, `id`) ON DELETE CASCADE;

--
-- Constraints for table `kyc_ownership_relationships`
--
ALTER TABLE `kyc_ownership_relationships`
  ADD CONSTRAINT `kyc_ownership_evidence_document_fk` FOREIGN KEY (`organization_id`,`owned_customer_id`,`evidence_document_id`) REFERENCES `kyc_customer_documents` (`organization_id`, `kyc_customer_id`, `id`),
  ADD CONSTRAINT `kyc_ownership_owned_customer_fk` FOREIGN KEY (`organization_id`,`owned_customer_id`) REFERENCES `kyc_customers` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_ownership_owner_customer_fk` FOREIGN KEY (`organization_id`,`owner_customer_id`) REFERENCES `kyc_customers` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_ownership_relationships_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_ownership_relationships_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_ownership_relationships_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `kyc_risk_assessments`
--
ALTER TABLE `kyc_risk_assessments`
  ADD CONSTRAINT `kyc_risk_assessments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_risk_assessments_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_risk_assessments_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_risk_customer_org_fk` FOREIGN KEY (`organization_id`,`customer_id`) REFERENCES `kyc_customers` (`organization_id`, `id`) ON DELETE CASCADE;

--
-- Constraints for table `kyc_risk_audit_logs`
--
ALTER TABLE `kyc_risk_audit_logs`
  ADD CONSTRAINT `kyc_risk_audit_assessment_org_fk` FOREIGN KEY (`organization_id`,`assessment_id`) REFERENCES `kyc_risk_assessments` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_risk_audit_edd_org_fk` FOREIGN KEY (`organization_id`,`edd_task_id`) REFERENCES `kyc_edd_tasks` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_risk_audit_logs_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_risk_audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `kyc_risk_methodologies`
--
ALTER TABLE `kyc_risk_methodologies`
  ADD CONSTRAINT `kyc_risk_methodologies_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kyc_risk_methodologies_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `kyc_risk_methodology_audit_logs`
--
ALTER TABLE `kyc_risk_methodology_audit_logs`
  ADD CONSTRAINT `kyc_risk_method_audit_org_methodology_fk` FOREIGN KEY (`organization_id`,`methodology_id`) REFERENCES `kyc_risk_methodologies` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kyc_risk_methodology_audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `organizations`
--
ALTER TABLE `organizations`
  ADD CONSTRAINT `organizations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `organization_case_workflow_rules`
--
ALTER TABLE `organization_case_workflow_rules`
  ADD CONSTRAINT `org_case_workflow_member_fk` FOREIGN KEY (`organization_id`,`default_assignee_id`) REFERENCES `organization_user` (`organization_id`, `user_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `organization_case_workflow_rules_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `organization_custom_roles`
--
ALTER TABLE `organization_custom_roles`
  ADD CONSTRAINT `organization_custom_roles_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `organization_custom_roles_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `organization_invitations`
--
ALTER TABLE `organization_invitations`
  ADD CONSTRAINT `organization_invitations_invited_by_foreign` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `organization_invitations_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `organization_provider_consents`
--
ALTER TABLE `organization_provider_consents`
  ADD CONSTRAINT `organization_provider_consents_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `organization_provider_consents_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `organization_provider_consents_revoked_by_foreign` FOREIGN KEY (`revoked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `organization_subscriptions`
--
ALTER TABLE `organization_subscriptions`
  ADD CONSTRAINT `organization_subscriptions_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `organization_subscriptions_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `organization_user`
--
ALTER TABLE `organization_user`
  ADD CONSTRAINT `organization_user_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `organization_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `platform_audit_logs`
--
ALTER TABLE `platform_audit_logs`
  ADD CONSTRAINT `platform_audit_logs_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `platform_audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `platform_provider_settings`
--
ALTER TABLE `platform_provider_settings`
  ADD CONSTRAINT `platform_provider_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `regulatory_filings`
--
ALTER TABLE `regulatory_filings`
  ADD CONSTRAINT `filings_org_template_fk` FOREIGN KEY (`organization_id`,`report_template_id`) REFERENCES `compliance_report_templates` (`organization_id`, `id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `regulatory_filings_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `regulatory_filings_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `regulatory_filings_prepared_by_foreign` FOREIGN KEY (`prepared_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `screening_audit_logs`
--
ALTER TABLE `screening_audit_logs`
  ADD CONSTRAINT `screening_audit_logs_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `screening_audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `screening_audit_match_org_fk` FOREIGN KEY (`organization_id`,`screening_match_id`) REFERENCES `screening_matches` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `screening_audit_run_org_fk` FOREIGN KEY (`organization_id`,`screening_run_id`) REFERENCES `screening_runs` (`organization_id`, `id`) ON DELETE CASCADE;

--
-- Constraints for table `screening_matches`
--
ALTER TABLE `screening_matches`
  ADD CONSTRAINT `screening_matches_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `screening_matches_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `screening_matches_run_org_fk` FOREIGN KEY (`organization_id`,`screening_run_id`) REFERENCES `screening_runs` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `screening_matches_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `screening_runs`
--
ALTER TABLE `screening_runs`
  ADD CONSTRAINT `screening_runs_customer_org_fk` FOREIGN KEY (`organization_id`,`customer_id`) REFERENCES `kyc_customers` (`organization_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `screening_runs_initiated_by_foreign` FOREIGN KEY (`initiated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `screening_runs_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
