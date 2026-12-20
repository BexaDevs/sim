package com.bexaplus.simping.ui

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Typography
import androidx.compose.runtime.Composable
import androidx.compose.ui.text.font.Font
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import com.bexaplus.simping.R

/** Cairo everywhere (bundled, OFL licence in assets/licenses), same as the web app and admin. */
val Cairo = FontFamily(
    Font(R.font.cairo_regular, FontWeight.Normal),
    Font(R.font.cairo_semibold, FontWeight.SemiBold),
    Font(R.font.cairo_bold, FontWeight.Bold),
)

private val base = Typography()

private val CairoTypography = Typography(
    displayLarge = base.displayLarge.copy(fontFamily = Cairo),
    displayMedium = base.displayMedium.copy(fontFamily = Cairo),
    displaySmall = base.displaySmall.copy(fontFamily = Cairo),
    headlineLarge = base.headlineLarge.copy(fontFamily = Cairo),
    headlineMedium = base.headlineMedium.copy(fontFamily = Cairo),
    headlineSmall = base.headlineSmall.copy(fontFamily = Cairo),
    titleLarge = base.titleLarge.copy(fontFamily = Cairo),
    titleMedium = base.titleMedium.copy(fontFamily = Cairo),
    titleSmall = base.titleSmall.copy(fontFamily = Cairo),
    bodyLarge = base.bodyLarge.copy(fontFamily = Cairo),
    bodyMedium = base.bodyMedium.copy(fontFamily = Cairo),
    bodySmall = base.bodySmall.copy(fontFamily = Cairo),
    labelLarge = base.labelLarge.copy(fontFamily = Cairo),
    labelMedium = base.labelMedium.copy(fontFamily = Cairo),
    labelSmall = base.labelSmall.copy(fontFamily = Cairo),
)

@Composable
fun SimPingTheme(content: @Composable () -> Unit) {
    MaterialTheme(typography = CairoTypography, content = content)
}
