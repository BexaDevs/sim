# Bouncy Castle is called directly (no reflection or JCA provider), so R8 keeps only what is used.
-dontwarn org.bouncycastle.**
# kotlinx.serialization
-keepattributes *Annotation*, InnerClasses
-keepclassmembers @kotlinx.serialization.Serializable class com.bexaplus.simping.** {
    *** Companion;
    kotlinx.serialization.KSerializer serializer(...);
}
