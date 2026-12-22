<?php

namespace App\Jobs;

// Preserve queued Threads jobs created before the shared refresh job.
final class RefreshThreads extends RefreshSocialToken {}
